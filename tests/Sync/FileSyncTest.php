<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Tests\Sync;

use Eightfold\EfqsAgents\Sync\FileSync;
use Eightfold\EfqsAgents\Sync\Header;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class FileSyncTest extends TestCase
{
    private string $directory = '';

    protected function tearDown(): void
    {
        $files = glob($this->directory . '/*');
        if (
            $this->directory !== ''
            && is_dir($this->directory)
            && is_array($files)
        ) {
            foreach ($files as $file) {
                unlink($file);
            }

            rmdir($this->directory);
        }
    }

    #[Test]
    public function absent_files_are_written_with_a_header(): void
    {
        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');

        parent::assertSame(['guide.md'], $result['written']);
        $contents = file_get_contents($this->directory . '/guide.md');
        parent::assertIsString($contents);
        parent::assertStringContainsString('Synced from 8fold/efqs-agents v1.0.0', $contents);
        parent::assertStringContainsString("# Guide\n", $contents);
    }

    #[Test]
    public function unmodified_files_accept_version_bumps(): void
    {
        $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        $result = $this->sync(['guide.md' => "# Guide\n"], 'v2.0.0');

        parent::assertSame(['guide.md'], $result['written']);
        $contents = file_get_contents($this->directory . '/guide.md');
        parent::assertIsString($contents);
        parent::assertStringContainsString('v2.0.0', $contents);
    }

    #[Test]
    public function locally_modified_files_are_skipped_unless_forced(): void
    {
        $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        $contents = file_get_contents($this->directory . '/guide.md');
        parent::assertIsString($contents);
        file_put_contents($this->directory . '/guide.md', $contents . "Local addition.\n");

        $result = $this->sync(['guide.md' => "# Guide v2\n"], 'v2.0.0');
        parent::assertSame(['guide.md'], $result['skipped']);
        parent::assertStringContainsString('Local addition.', $this->read('guide.md'));

        $forced = $this->sync(['guide.md' => "# Guide v2\n"], 'v2.0.0', force: true);
        parent::assertSame(['guide.md'], $forced['written']);
        parent::assertStringNotContainsString('Local addition.', $this->read('guide.md'));
        parent::assertStringContainsString('# Guide v2', $this->read('guide.md'));
    }

    #[Test]
    public function consumer_owned_files_without_a_header_are_never_touched(): void
    {
        file_put_contents($this->target() . '/guide.md', "# Consumer's own guide\n");

        $result = $this->sync(['guide.md' => "# Canonical\n"], 'v1.0.0');

        parent::assertSame(['guide.md'], $result['foreign']);
        parent::assertSame([], $result['written']);
        parent::assertSame("# Consumer's own guide\n", $this->read('guide.md'));
    }

    #[Test]
    public function stale_synced_files_are_removed_on_write_and_reported_on_check(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');

        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        parent::assertSame(['old.md'], $result['stale']);
        parent::assertFileDoesNotExist($this->directory . '/old.md');

        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');
        $check = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', mode: FileSync::CHECK);
        parent::assertSame(['old.md'], $check['stale']);
        parent::assertFileExists($this->directory . '/old.md');
    }

    #[Test]
    public function excluded_files_are_never_swept_as_stale(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'deferred.md' => "# Deferred\n"], 'v1.0.0');

        $result = (new FileSync('v1.0.0'))->sync(
            ['guide.md' => "# Guide\n"],
            $this->target(),
            FileSync::WRITE,
            false,
            ['deferred.md'],
        );

        parent::assertSame([], $result['stale']);
        parent::assertFileExists($this->directory . '/deferred.md');
    }

    #[Test]
    public function prunable_files_are_reported_but_left_in_place_without_the_prune_flag(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');

        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', prunable: ['old.md']);

        parent::assertSame(['old.md'], $result['prunable']);
        parent::assertSame([], $result['stale']);
        parent::assertFileExists($this->directory . '/old.md');
    }

    #[Test]
    public function prunable_files_are_removed_under_prune(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');

        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', prunable: ['old.md'], prune: true);

        parent::assertSame(['old.md'], $result['pruned']);
        parent::assertSame([], $result['prunable']);
        parent::assertFileDoesNotExist($this->directory . '/old.md');
    }

    #[Test]
    public function check_mode_reports_prunable_without_removing(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');

        $check = $this->sync(
            ['guide.md' => "# Guide\n"],
            'v1.0.0',
            mode: FileSync::CHECK,
            prunable: ['old.md'],
        );

        parent::assertSame(['old.md'], $check['prunable']);
        parent::assertSame([], $check['pruned']);
        parent::assertFileExists($this->directory . '/old.md');
    }

    #[Test]
    public function check_mode_reports_without_writing(): void
    {
        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', mode: FileSync::CHECK);

        parent::assertSame([], $result['written']);
        parent::assertSame(['guide.md (missing)'], $result['drifted']);
        parent::assertFileDoesNotExist($this->directory . '/guide.md');
    }

    #[Test]
    public function headers_round_trip_through_wrap_and_parse(): void
    {
        $wrapped = Header::wrap("# Title\n\nBody.\n", 'v1.2.3');
        $parsed = Header::parse($wrapped);

        parent::assertNotNull($parsed);
        parent::assertSame(hash('sha256', "# Title\n\nBody.\n"), $parsed['hash']);
        parent::assertSame("# Title\n\nBody.\n", $parsed['payload']);
        parent::assertNull(Header::parse("# No header here\n"));
    }

    /**
     * @param array<string, string> $canonical
     * @param FileSync::WRITE|FileSync::CHECK $mode
     * @param list<string> $prunable
     * @return array{
     *     written: list<string>,
     *     skipped: list<string>,
     *     foreign: list<string>,
     *     stale: list<string>,
     *     prunable: list<string>,
     *     pruned: list<string>,
     *     drifted: list<string>
     * }
     */
    private function sync(
        array $canonical,
        string $version,
        string $mode = FileSync::WRITE,
        bool $force = false,
        array $prunable = [],
        bool $prune = false
    ): array {
        return (new FileSync($version))->sync($canonical, $this->target(), $mode, $force, [], $prunable, $prune);
    }

    private function target(): string
    {
        if ($this->directory === '') {
            $path = sys_get_temp_dir() . '/efqs-sync-' . sodium_bin2hex(random_bytes(6));
            if (mkdir($path, 0755, true) === false) {
                throw new RuntimeException('Unable to create the test directory.');
            }

            $this->directory = $path;
        }

        return $this->directory;
    }

    private function read(string $name): string
    {
        $contents = file_get_contents($this->directory . '/' . $name);
        if ($contents === false) {
            throw new RuntimeException('Unable to read test file: ' . $name);
        }

        return $contents;
    }
}
