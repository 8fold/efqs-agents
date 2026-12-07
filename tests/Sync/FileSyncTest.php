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
        if ($this->directory !== '' && is_dir($this->directory) && is_array($files)) {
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

        self::assertSame(['guide.md'], $result['written']);
        $contents = file_get_contents($this->directory . '/guide.md');
        self::assertIsString($contents);
        self::assertStringContainsString('Synced from 8fold/efqs-agents v1.0.0', $contents);
        self::assertStringContainsString("# Guide\n", $contents);
    }

    #[Test]
    public function unmodified_files_accept_version_bumps(): void
    {
        $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        $result = $this->sync(['guide.md' => "# Guide\n"], 'v2.0.0');

        self::assertSame(['guide.md'], $result['written']);
        $contents = file_get_contents($this->directory . '/guide.md');
        self::assertIsString($contents);
        self::assertStringContainsString('v2.0.0', $contents);
    }

    #[Test]
    public function locally_modified_files_are_skipped_unless_forced(): void
    {
        $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        $contents = file_get_contents($this->directory . '/guide.md');
        self::assertIsString($contents);
        file_put_contents($this->directory . '/guide.md', $contents . "Local addition.\n");

        $result = $this->sync(['guide.md' => "# Guide v2\n"], 'v2.0.0');
        self::assertSame(['guide.md'], $result['skipped']);
        self::assertStringContainsString('Local addition.', $this->read('guide.md'));

        $forced = $this->sync(['guide.md' => "# Guide v2\n"], 'v2.0.0', force: true);
        self::assertSame(['guide.md'], $forced['written']);
        self::assertStringNotContainsString('Local addition.', $this->read('guide.md'));
        self::assertStringContainsString('# Guide v2', $this->read('guide.md'));
    }

    #[Test]
    public function consumer_owned_files_without_a_header_are_never_touched(): void
    {
        file_put_contents($this->target() . '/guide.md', "# Consumer's own guide\n");

        $result = $this->sync(['guide.md' => "# Canonical\n"], 'v1.0.0');

        self::assertSame(['guide.md'], $result['foreign']);
        self::assertSame([], $result['written']);
        self::assertSame("# Consumer's own guide\n", $this->read('guide.md'));
    }

    #[Test]
    public function stale_synced_files_are_removed_on_write_and_reported_on_check(): void
    {
        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');

        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0');
        self::assertSame(['old.md'], $result['stale']);
        self::assertFileDoesNotExist($this->directory . '/old.md');

        $this->sync(['guide.md' => "# Guide\n", 'old.md' => "# Old\n"], 'v1.0.0');
        $check = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', mode: FileSync::CHECK);
        self::assertSame(['old.md'], $check['stale']);
        self::assertFileExists($this->directory . '/old.md');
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

        self::assertSame([], $result['stale']);
        self::assertFileExists($this->directory . '/deferred.md');
    }

    #[Test]
    public function check_mode_reports_without_writing(): void
    {
        $result = $this->sync(['guide.md' => "# Guide\n"], 'v1.0.0', mode: FileSync::CHECK);

        self::assertSame([], $result['written']);
        self::assertSame(['guide.md (missing)'], $result['drifted']);
        self::assertFileDoesNotExist($this->directory . '/guide.md');
    }

    #[Test]
    public function headers_round_trip_through_wrap_and_parse(): void
    {
        $wrapped = Header::wrap("# Title\n\nBody.\n", 'v1.2.3');
        $parsed = Header::parse($wrapped);

        self::assertNotNull($parsed);
        self::assertSame(hash('sha256', "# Title\n\nBody.\n"), $parsed['hash']);
        self::assertSame("# Title\n\nBody.\n", $parsed['payload']);
        self::assertNull(Header::parse("# No header here\n"));
    }

    /**
     * @param array<string, string> $canonical
     * @param FileSync::WRITE|FileSync::CHECK $mode
     * @return array{
     *     written: list<string>,
     *     skipped: list<string>,
     *     foreign: list<string>,
     *     stale: list<string>,
     *     drifted: list<string>
     * }
     */
    private function sync(
        array $canonical,
        string $version,
        string $mode = FileSync::WRITE,
        bool $force = false
    ): array {
        return (new FileSync($version))->sync($canonical, $this->target(), $mode, $force);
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
