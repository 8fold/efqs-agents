<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Tests\Sync;

use Eightfold\EfqsAgents\Sync\EfqsCommand;
use Eightfold\EfqsContracts\SubclassRationale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class EfqsCommandTest extends TestCase
{
    private string $package = '';

    private string $consumer = '';

    /** @var list<string> */
    private array $lines = [];

    protected function setUp(): void
    {
        $this->writePackageFile('docs/guide.md', "# Guide\n");
        $this->writePackageFile('conventions/Alpha/instructions.md', "# Alpha\n");
        $this->writePackageFile('instructions/ops.instructions.md', "# Ops\n");
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->package);
        $this->removeTree($this->consumer);
    }

    #[Test]
    public function an_unknown_command_exits_1_and_prints_usage(): void
    {
        $exit = $this->runCommand(['efqs', 'nope']);

        parent::assertSame(1, $exit);
        parent::assertSame('Unknown command: nope', $this->lines[0]);
        parent::assertStringContainsString('Usage:', implode("\n", $this->lines));
    }

    #[Test]
    public function no_command_exits_0_and_prints_usage(): void
    {
        $exit = $this->runCommand(['efqs']);

        parent::assertSame(0, $exit);
        parent::assertStringContainsString('Usage:', implode("\n", $this->lines));
    }

    #[Test]
    public function sync_docs_writes_with_a_header_and_reports_each_file(): void
    {
        $exit = $this->runCommand(['efqs', 'sync-docs', $this->consumer()]);

        parent::assertSame(0, $exit);
        parent::assertContains('synced: docs/8fold/guide.md', $this->lines);

        $contents = file_get_contents($this->consumer() . '/docs/8fold/guide.md');
        parent::assertIsString($contents);
        parent::assertStringContainsString('Synced from 8fold/efqs-agents v9.9.9', $contents);
    }

    #[Test]
    public function check_mode_fails_on_drift_without_writing(): void
    {
        $exit = $this->runCommand(['efqs', 'sync-docs', '--check', $this->consumer()]);

        parent::assertSame(1, $exit);
        parent::assertContains('drifted: docs/8fold/guide.md (missing)', $this->lines);
        parent::assertContains('sync check failed: 1 file(s) out of sync.', $this->lines);
        parent::assertFileDoesNotExist($this->consumer() . '/docs/8fold/guide.md');
    }

    #[Test]
    public function check_mode_passes_on_a_clean_tree(): void
    {
        $this->writeConsumerFile(
            'composer.json',
            '{"name": "scratch/consumer", "extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["Alpha", "ops"], "exclude": []}}}}',
        );
        $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);
        $exit = $this->runCommand(['efqs', 'sync-instructions', '--check', $this->consumer()]);

        parent::assertSame(0, $exit);
        parent::assertContains('sync check passed.', $this->lines);
        parent::assertFileExists($this->consumer() . '/.github/instructions/8fold-ops.instructions.md');
    }

    #[Test]
    public function instructions_are_strict_opt_in_without_an_include_list(): void
    {
        $exit = $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);

        parent::assertSame(0, $exit);
        parent::assertContains(
            'config warning: instructions sync is strict opt-in: no instruction files sync until'
            . ' their slugs are listed in extra.efqs-agents.instructions.include',
            $this->lines,
        );
        parent::assertFileDoesNotExist(
            $this->consumer() . '/.github/instructions/8fold-Alpha.instructions.md',
        );
    }

    #[Test]
    public function unlisted_synced_instructions_are_prunable_then_pruned(): void
    {
        $includeBoth = '{"name": "scratch/consumer", "extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["Alpha", "ops"]}}}}';
        $this->writeConsumerFile('composer.json', $includeBoth);
        $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);
        parent::assertFileExists($this->consumer() . '/.github/instructions/8fold-ops.instructions.md');

        $includeAlphaOnly = '{"name": "scratch/consumer", "extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["Alpha"], "exclude": ["ops"]}}}}';
        $this->writeConsumerFile('composer.json', $includeAlphaOnly);

        $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);
        parent::assertContains(
            'prunable (not in include; --prune to remove): .github/instructions/8fold-ops.instructions.md',
            $this->lines,
        );
        parent::assertFileExists($this->consumer() . '/.github/instructions/8fold-ops.instructions.md');

        $checked = $this->runCommand(['efqs', 'sync-instructions', '--check', $this->consumer()]);
        parent::assertSame(1, $checked);

        $this->runCommand(['efqs', 'sync-instructions', '--prune', $this->consumer()]);
        parent::assertContains('pruned: .github/instructions/8fold-ops.instructions.md', $this->lines);
        parent::assertFileDoesNotExist($this->consumer() . '/.github/instructions/8fold-ops.instructions.md');
    }

    #[Test]
    public function analyzer_registrations_cross_check_against_the_include_list(): void
    {
        $this->writeConsumerFile('composer.json', '{"name": "scratch/consumer"}');
        $this->writeConsumerFile(
            'phpcs.xml',
            '<?xml version="1.0"?><ruleset><rule ref="EfqsPHPCS.Classes.Alpha"/></ruleset>',
        );

        $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);
        parent::assertContains(
            'config warning: analyzer cross-check: convention "Alpha" is registered in phpstan.neon'
            . ' or phpcs.xml but its instruction is not synced'
            . ' (add its slug to extra.efqs-agents.instructions.include or exclude)',
            $this->lines,
        );

        $include = '{"name": "scratch/consumer", "extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["Alpha", "ops"]}}}}';
        $this->writeConsumerFile('composer.json', $include);
        $this->writeConsumerFile('phpcs.xml', '<?xml version="1.0"?><ruleset></ruleset>');

        $this->runCommand(['efqs', 'sync-instructions', $this->consumer()]);
        parent::assertContains(
            'config warning: analyzer cross-check: instruction "Alpha" syncs but no analyzer rule'
            . ' for it is registered in phpstan.neon or phpcs.xml',
            $this->lines,
        );
    }

    #[Test]
    public function config_warnings_print_without_failing_either_mode(): void
    {
        $composer = '{"name": "scratch/consumer", "extra": {"efqs-agents": {"docz": {}, "docs": {'
            . '"include": ["guide.md"]}}}}';
        $this->writeConsumerFile('composer.json', $composer);

        $written = $this->runCommand(['efqs', 'sync-docs', $this->consumer()]);
        parent::assertSame(0, $written);
        parent::assertContains('config warning: unknown key "docz" in extra.efqs-agents', $this->lines);

        $checked = $this->runCommand(['efqs', 'sync-docs', '--check', $this->consumer()]);
        parent::assertSame(0, $checked);
        parent::assertContains('config warning: unknown key "docz" in extra.efqs-agents', $this->lines);
    }

    /**
     * @param list<string> $argv
     */
    private function runCommand(array $argv): int
    {
        $this->lines = [];
        $command = new EfqsCommand(function (string $message): void {
            $this->lines[] = $message;
        });

        return $command->run($argv, $this->package(), 'v9.9.9');
    }

    private function writePackageFile(string $relativePath, string $contents): void
    {
        $this->writeFile($this->package(), $relativePath, $contents);
    }

    private function writeConsumerFile(string $relativePath, string $contents): void
    {
        $this->writeFile($this->consumer(), $relativePath, $contents);
    }

    private function writeFile(string $root, string $relativePath, string $contents): void
    {
        $path = $root . '/' . $relativePath;
        $directory = dirname($path);
        if (is_dir($directory) === false && mkdir($directory, 0755, true) === false) {
            throw new RuntimeException('Unable to create the test directory: ' . $directory);
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Unable to write the test file: ' . $path);
        }
    }

    private function package(): string
    {
        if ($this->package === '') {
            $this->package = $this->makeDirectory('efqs-package-');
        }

        return $this->package;
    }

    private function consumer(): string
    {
        if ($this->consumer === '') {
            $this->consumer = $this->makeDirectory('efqs-consumer-');
        }

        return $this->consumer;
    }

    private function makeDirectory(string $prefix): string
    {
        $path = sys_get_temp_dir() . '/' . $prefix . sodium_bin2hex(random_bytes(6));
        if (mkdir($path, 0755, true) === false) {
            throw new RuntimeException('Unable to create the test directory.');
        }

        return $path;
    }

    private function removeTree(string $directory): void
    {
        if ($directory === '' || is_dir($directory) === false) {
            return;
        }

        $entries = scandir($directory);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if (($entry === '.') || ($entry === '..')) {
                continue;
            }

            $path = $directory . '/' . $entry;
            if (is_dir($path)) {
                $this->removeTree($path);
                continue;
            }

            unlink($path);
        }

        rmdir($directory);
    }
}
