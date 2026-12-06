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
        sync-instructions Sync convention instructions into
                          <target-root>/.github/instructions/ as
                          8fold-<Convention>.instructions.md.

        --check   Report drift and exit 1 without writing (for CI).
        --force   Overwrite locally modified synced files.

        TEXT;

    /**
     * @param list<string> $argv the raw argv including the script name
     */
    public static function run(array $argv, string $packageRoot, ?string $version = null): int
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
        $mode = ($check) ? FileSync::CHECK : FileSync::WRITE;

        return match ($command) {
            'sync-docs' => self::report(
                'docs/8fold',
                $sync->sync(Sources::docs($packageRoot), $targetRoot . '/docs/8fold', $mode, $force),
                $check,
            ),
            'sync-instructions' => self::report(
                '.github/instructions',
                $sync->sync(
                    Sources::instructions($packageRoot),
                    $targetRoot . '/.github/instructions',
                    $mode,
                    $force,
                ),
                $check,
            ),
            default => self::usage($command),
        };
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
    private static function report(string $surface, array $result, bool $check): int
    {
        foreach ($result['written'] as $name) {
            self::line('synced: ' . $surface . '/' . $name);
        }
        foreach ($result['skipped'] as $name) {
            self::line('skipped (locally modified; --force to overwrite): ' . $surface . '/' . $name);
        }
        foreach ($result['foreign'] as $name) {
            self::line('foreign (no sync header; not touched): ' . $surface . '/' . $name);
        }
        foreach ($result['stale'] as $name) {
            $verb = 'removed stale: ';
            if ($check) {
                $verb = 'stale: ';
            }
            self::line($verb . $surface . '/' . $name);
        }
        foreach ($result['drifted'] as $name) {
            self::line('drifted: ' . $surface . '/' . $name);
        }

        $drift = count($result['drifted']) + count($result['stale']) + count($result['skipped']);
        if ($check && $drift > 0) {
            self::line('sync check failed: ' . $drift . ' file(s) out of sync.');
            return 1;
        }

        if ($check) {
            self::line('sync check passed.');
        }

        return 0;
    }

    private static function usage(?string $command): int
    {
        if ($command !== null) {
            self::line('Unknown command: ' . $command);
        }
        self::line(self::USAGE);

        return ($command === null) ? 0 : 1;
    }

    private static function line(string $message): void
    {
        fwrite(STDOUT, $message . "\n");
    }
}
