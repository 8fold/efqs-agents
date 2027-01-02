<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;

use Eightfold\EfqsAgents\Sync\AnalyzerRegistrations;
use Eightfold\EfqsAgents\Sync\Config;
use Eightfold\EfqsAgents\Sync\FileSync;
use Eightfold\EfqsAgents\Sync\Sources;
use Eightfold\EfqsAgents\Sync\Version;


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
          efqs sync-instructions [--check] [--force] [--prune] [target-root]

        sync-docs         Sync package docs into <target-root>/docs/8fold/.
        sync-instructions Sync convention and operational instructions into
                          <target-root>/.github/instructions/ as
                          8fold-<Name>.instructions.md. Strict opt-in: nothing
                          syncs until slugs are listed in
                          extra.efqs-agents.instructions.include.

        --check   Report drift and exit 1 without writing (for CI).
        --force   Overwrite locally modified synced files.
        --prune   Remove synced files the config no longer includes.

        Choose what syncs via "extra"."efqs-agents" in the consumer's
        composer.json; see the package README.

        TEXT;

    /** @var callable(string): void */
    private $write;

    /**
     * @param null|callable(string): void $write output sink; defaults to STDOUT
     */
    #[MagicConstruct]
    public function __construct(?callable $write = null)
    {
        $this->write = $write ?? function (string $message): void {
            fwrite(STDOUT, $message . "\n");
        };
    }

    /**
     * @param list<string> $argv the raw argv including the script name
     */
    #[Command]
    public function run(array $argv, string $packageRoot, ?string $version = null): int
    {
        $arguments = array_slice($argv, 1);
        $check = in_array('--check', $arguments, true);
        $force = in_array('--force', $arguments, true);
        $prune = in_array('--prune', $arguments, true);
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
            'sync-docs' => self::syncSurface(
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
            'sync-instructions' => self::syncInstructions(
                $sync,
                $config,
                Sources::instructions($packageRoot),
                $targetRoot,
                $mode,
                $force,
                $check,
                $prune,
            ),
            default => self::usage($command),
        };
    }

    /**
     * The instructions surface under strict opt-in: the upstream map is keyed
     * by slug, config filters by slug, FileSync receives the flattened
     * filename => payload map plus the filenames of upstream files the config
     * does not include (prunable). The analyzer cross-check audits the triple
     * registration — analyzers, sniffs, synced instructions — as warnings.
     *
     * @param array<string, array{filename: string, payload: string, origin: string}> $bySlug
     * @param FileSync::WRITE|FileSync::CHECK $mode
     */
    #[Command]
    private function syncInstructions(
        FileSync $sync,
        Config $config,
        array $bySlug,
        string $targetRoot,
        string $mode,
        bool $force,
        bool $check,
        bool $prune
    ): int {
        $include = $config->includedSlugs();
        $exclude = $config->excludedNames('instructions');
        $warnings = array_merge(
            $config->warnings(),
            $config->diagnostics('instructions', $bySlug),
            AnalyzerRegistrations::crossCheck($targetRoot, $bySlug, $include, $exclude),
        );
        foreach ($warnings as $warning) {
            self::line('config warning: ' . $warning);
        }

        $canonical = [];
        foreach ($config->filterInstructions($bySlug) as $entry) {
            $canonical[$entry['filename']] = $entry['payload'];
        }

        $prunable = [];
        foreach ($bySlug as $slug => $entry) {
            if (in_array($slug, $include, true) === false) {
                $prunable[] = $entry['filename'];
            }
        }

        $result = $sync->sync(
            $canonical,
            $targetRoot . '/.github/instructions',
            $mode,
            $force,
            [],
            $prunable,
            $prune,
        );

        return self::report('.github/instructions', $result, $check);
    }

    /**
     * @param array<string, string> $upstream upstream filename => payload
     * @param FileSync::WRITE|FileSync::CHECK $mode
     */
    #[Command]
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
            self::line('config warning: ' . $warning);
        }

        $result = $sync->sync(
            $config->filter($surfaceKey, $upstream),
            $targetDirectory,
            $mode,
            $force,
            $config->excludedNames($surfaceKey),
        );

        return self::report($surfaceLabel, $result, $check);
    }

    /**
     * @param array{
     *     written: list<string>,
     *     skipped: list<string>,
     *     foreign: list<string>,
     *     stale: list<string>,
     *     prunable: list<string>,
     *     pruned: list<string>,
     *     drifted: list<string>
     * } $result
     */
    #[Command]
    private function report(string $surface, array $result, bool $check): int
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

        foreach ($result['prunable'] as $name) {
            self::line('prunable (not in include; --prune to remove): ' . $surface . '/' . $name);
        }

        foreach ($result['pruned'] as $name) {
            self::line('pruned: ' . $surface . '/' . $name);
        }

        foreach ($result['drifted'] as $name) {
            self::line('drifted: ' . $surface . '/' . $name);
        }

        $drift = count($result['drifted']) + count($result['stale'])
            + count($result['skipped']) + count($result['prunable']);
        if ($check && $drift > 0) {
            self::line('sync check failed: ' . $drift . ' file(s) out of sync.');
            return 1;
        }

        if ($check) {
            self::line('sync check passed.');
        }

        return 0;
    }

    #[Command]
    private function usage(?string $command): int
    {
        if ($command !== null) {
            self::line('Unknown command: ' . $command);
        }

        self::line(self::USAGE);

        return ($command === null) ? 0 : 1;
    }

    #[Command]
    private function line(string $message): void
    {
        ($this->write)($message);
    }
}
