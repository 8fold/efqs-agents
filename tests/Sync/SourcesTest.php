<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Tests\Sync;

use Eightfold\EfqsAgents\Sync\Sources;
use Eightfold\EfqsContracts\SubclassRationale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class SourcesTest extends TestCase
{
    private string $directory = '';

    protected function tearDown(): void
    {
        if ($this->directory === '') {
            return;
        }

        $files = glob($this->directory . '/conventions/*/instructions.md');
        if ($files !== false) {
            foreach ($files as $file) {
                unlink($file);
            }
        }

        $directories = glob($this->directory . '/conventions/*');
        if ($directories !== false) {
            foreach ($directories as $directory) {
                rmdir($directory);
            }
        }

        $operational = glob($this->directory . '/instructions/*.md');
        if ($operational !== false) {
            foreach ($operational as $file) {
                unlink($file);
            }
        }

        $syncDirectories = ['conventions', 'instructions'];
        foreach ($syncDirectories as $directory) {
            $path = $this->directory . '/' . $directory;
            if (is_dir($path)) {
                rmdir($path);
            }
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    #[Test]
    public function instructions_merge_conventions_and_operational_files(): void
    {
        $this->write('conventions/Standalone/instructions.md', "# Standalone\n");
        $this->write('instructions/graphify.instructions.md', "# Graph\n");

        $map = Sources::instructions($this->target());

        parent::assertSame(
            [
                'Standalone' => [
                    'filename' => '8fold-Standalone.instructions.md',
                    'payload' => "# Standalone\n",
                    'origin' => 'convention',
                ],
                'graphify' => [
                    'filename' => '8fold-graphify.instructions.md',
                    'payload' => "# Graph\n",
                    'origin' => 'operational',
                ],
            ],
            $map,
        );
    }

    #[Test]
    public function a_name_collision_between_source_sets_is_a_build_error(): void
    {
        $this->write('conventions/graphify/instructions.md', "# Convention\n");
        $this->write('instructions/Graphify.instructions.md', "# Operational\n");

        parent::expectException(RuntimeException::class);
        parent::expectExceptionMessage('Instruction name collision: 8fold-Graphify.instructions.md');

        Sources::instructions($this->target());
    }

    private function write(string $relativePath, string $contents): void
    {
        $path = $this->target() . '/' . $relativePath;
        $directory = dirname($path);
        if (is_dir($directory) === false && mkdir($directory, 0755, true) === false) {
            throw new RuntimeException('Unable to create the test directory: ' . $directory);
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Unable to write the test file: ' . $path);
        }
    }

    private function target(): string
    {
        if ($this->directory === '') {
            $path = sys_get_temp_dir() . '/efqs-sources-' . sodium_bin2hex(random_bytes(6));
            if (mkdir($path, 0755, true) === false) {
                throw new RuntimeException('Unable to create the test directory.');
            }

            $this->directory = $path;
        }

        return $this->directory;
    }
}
