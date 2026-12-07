<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

/**
 * The vendor/bin/efqs entry point's command dispatcher. One binary with
 * subcommands: a single-purpose binary makes the second command a breaking
 * reshape, so dispatch exists from the first command on.
 */
final class EfqsCommand
{
    private const string USAGE = <<<'TEXT'
        efqs — 8fold Quality Suite sync

        Usage:
          efqs sync-docs [--check] [--force] [target-root]
          efqs sync-instructions [--check] [--force] [target-root]

        sync-docs         Sync package docs into <target-root>/docs/8fold/.
        sync-instructions Sync convention and operational instructions into
                          <target-root>/.github/instructions/ as
                          8fold-<Name>.instructions.md.

        --check   Report drift and exit 1 without writing (for CI).
        --force   Overwrite locally modified synced files.

        Choose what syncs via "extra"."efqs-agents" in the consumer's
        composer.json; see the package README.

        TEXT;

    /** @var callable(string): void */
    private $write;

    /**
     * @param null|callable(string): void $write output sink; defaults to STDOUT
     */
    public function __construct(?callable $write = null)
    {
        $this->write = $write ?? function (string $message): void {
            fwrite(STDOUT, $message . "\n");
        };
    }

    /**
     * @param list<string> $argv the raw argv including the script name
     */
    public function run(array $argv, string $packageRoot, ?string $version = null): int
    {
        $arguments = array_slice($argv, 1);
        $check = in_array('--check', $arguments, true);
        $force = in_array('--force', $arguments, true);
        $arguments = array_values(
            array_filter($arguments, fn (string $a): bool => str_starts_with($a, '--') === false)
        );

        $command = $arguments[0] ?? null;
        $targetRoot = $arguments[1] ?? getcwd();
        if ($targetRoot === false) {
            $targetRoot = '.';
        }

        $sync = new FileSync($version ?? Version::current());
        $config = Config::load($targetRoot);
        $mode = ($check) ? FileSync::CHECK : FileSync::WRITE;

        return match ($command) {
            'sync-docs' => $this->syncSurface(
                $sync,
                $config,
                'docs',
                'docs/8fold',
                Sources::docs($packageRoot),
                $targetRoot . '/docs/8fold',
                $mode,
                $force,
                $check,
            ),
            'sync-instructions' => $this->syncSurface(
                $sync,
                $config,
                'instructions',
                '.github/instructions',
                Sources::instructions($packageRoot),
                $targetRoot . '/.github/instructions',
                $mode,
                $force,
                $check,
            ),
            default => $this->usage($command),
        };
    }

    /**
     * @param array<string, string> $upstream upstream filename => payload
     * @param FileSync::WRITE|FileSync::CHECK $mode
     */
    private function syncSurface(
        FileSync $sync,
        Config $config,
        string $surfaceKey,
        string $surfaceLabel,
        array $upstream,
        string $targetDirectory,
        string $mode,
        bool $force,
        bool $check
    ): int {
        foreach (array_merge($config->warnings(), $config->diagnostics($surfaceKey, $upstream)) as $warning) {
            $this->line('config warning: ' . $warning);
        }

        $result = $sync->sync(
            $config->filter($surfaceKey, $upstream),
            $targetDirectory,
            $mode,
            $force,
            $config->excludedNames($surfaceKey),
        );

        return $this->report($surfaceLabel, $result, $check);
    }

    /**
     * @param array{
     *     written: list<string>,
     *     skipped: list<string>,
     *     foreign: list<string>,
     *     stale: list<string>,
     *     drifted: list<string>
     * } $result
     */
    private function report(string $surface, array $result, bool $check): int
    {
        foreach ($result['written'] as $name) {
            $this->line('synced: ' . $surface . '/' . $name);
        }
        foreach ($result['skipped'] as $name) {
            $this->line('skipped (locally modified; --force to overwrite): ' . $surface . '/' . $name);
        }
        foreach ($result['foreign'] as $name) {
            $this->line('foreign (no sync header; not touched): ' . $surface . '/' . $name);
        }
        foreach ($result['stale'] as $name) {
            $verb = 'removed stale: ';
            if ($check) {
                $verb = 'stale: ';
            }
            $this->line($verb . $surface . '/' . $name);
        }
        foreach ($result['drifted'] as $name) {
            $this->line('drifted: ' . $surface . '/' . $name);
        }

        $drift = count($result['drifted']) + count($result['stale']) + count($result['skipped']);
        if ($check && $drift > 0) {
            $this->line('sync check failed: ' . $drift . ' file(s) out of sync.');
            return 1;
        }

        if ($check) {
            $this->line('sync check passed.');
        }

        return 0;
    }

    private function usage(?string $command): int
    {
        if ($command !== null) {
            $this->line('Unknown command: ' . $command);
        }
        $this->line(self::USAGE);

        return ($command === null) ? 0 : 1;
    }

    private function line(string $message): void
    {
        ($this->write)($message);
    }
}
