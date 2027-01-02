<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsAgents\Sync\Header;
use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;

use RuntimeException;

/**
 * The sync state machine for one directory of canonical files:
 *
 * - absent locally: write (check mode: report missing).
 * - present with a header whose recorded hash still matches the local
 *   payload: overwrite cleanly (unmodified since last sync; version bumps
 *   flow through).
 * - present with a header whose recorded hash no longer matches: locally
 *   modified — skip with a warning unless forced.
 * - present without a header: consumer-owned — never touched; reported as
 *   foreign when its name collides with a canonical file.
 * - local files carrying a sync header with no canonical counterpart are
 *   stale: removed on sync, reported in check mode — unless the consumer's
 *   config excludes them, in which case they are not managed by sync at all.
 * - local files carrying a sync header whose upstream file exists but is not
 *   included by the consumer's config are prunable: reported on every run,
 *   counted as drift in check mode, and removed only under --prune (the
 *   config is the complete source of truth; prune is the sweep).
 */
final class FileSync
{
    public const string WRITE = 'write';

    public const string CHECK = 'check';

    #[MagicConstruct]
    public function __construct(
        private readonly string $version,
    ) {
    }

    /**
     * @param array<string, string> $canonical target filename => payload
     * @param self::WRITE|self::CHECK $mode
     * @param list<string> $excluded filenames the consumer's config excludes;
     *     never written and never swept as stale
     * @param list<string> $prunable filenames with an upstream counterpart the
     *     consumer's config does not include; swept only when $prune is set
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
    #[Command]
    public function sync(
        array $canonical,
        string $targetDirectory,
        string $mode,
        bool $force,
        array $excluded = [],
        array $prunable = [],
        bool $prune = false
    ): array {
        $result = [
            'written' => [],
            'skipped' => [],
            'foreign' => [],
            'stale' => [],
            'prunable' => [],
            'pruned' => [],
            'drifted' => [],
        ];

        ksort($canonical);
        foreach ($canonical as $name => $payload) {
            $target = $targetDirectory . '/' . $name;
            $this->syncOne($name, $target, $payload, $mode, $force, $result);
        }

        foreach ($this->localSyncedFiles($targetDirectory) as $name) {
            if (in_array($name, $prunable, true)) {
                if (($prune) && ($mode === self::WRITE)) {
                    unlink($targetDirectory . '/' . $name);
                    $result['pruned'][] = $name;
                    continue;
                }

                $result['prunable'][] = $name;
                continue;
            }

            $managed = (array_key_exists($name, $canonical) === false)
                && (in_array($name, $excluded, true) === false);
            if ($managed) {
                $result['stale'][] = $name;
                if ($mode === self::WRITE) {
                    unlink($targetDirectory . '/' . $name);
                }
            }
        }

        return $result;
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
    private function syncOne(
        string $name,
        string $target,
        string $payload,
        string $mode,
        bool $force,
        array &$result
    ): void {
        if (is_file($target) === false) {
            $this->apply($name, $target, $payload, $mode, 'missing', $result);
            return;
        }

        $contents = file_get_contents($target);
        if ($contents === false) {
            throw new RuntimeException('Unable to read sync target: ' . $target);
        }

        $existing = Header::parse($contents);
        if ($existing === null) {
            $result['foreign'][] = $name;
            return;
        }

        $localHash = Header::hash($existing['payload']);
        $canonicalHash = Header::hash($payload);
        if ($localHash !== $existing['hash']) {
            if ($force && $mode === self::WRITE) {
                file_put_contents($target, Header::wrap($payload, $this->version));
                $result['written'][] = $name;
                return;
            }

            $result['skipped'][] = $name;
            return;
        }

        if ($existing['hash'] === $canonicalHash && $mode === self::WRITE) {
            // Unmodified since last sync and payload unchanged: rewrite only
            // when the header itself is stale (a version bump).
            $wrapped = Header::wrap($payload, $this->version);
            if ($contents !== $wrapped) {
                file_put_contents($target, $wrapped);
                $result['written'][] = $name;
            }

            return;
        }

        if ($existing['hash'] !== $canonicalHash) {
            $this->apply($name, $target, $payload, $mode, 'outdated', $result);
        }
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
    private function apply(
        string $name,
        string $target,
        string $payload,
        string $mode,
        string $reason,
        array &$result
    ): void {
        if ($mode === self::CHECK) {
            $result['drifted'][] = $name . ' (' . $reason . ')';
            return;
        }

        $directory = dirname($target);
        if (is_dir($directory) === false && mkdir($directory, 0755, true) === false) {
            throw new RuntimeException('Unable to create sync directory: ' . $directory);
        }

        file_put_contents($target, Header::wrap($payload, $this->version));
        $result['written'][] = $name;
    }

    /**
     * @return list<string>
     */
    #[Query]
    private function localSyncedFiles(string $targetDirectory): array
    {
        if (is_dir($targetDirectory) === false) {
            return [];
        }

        $files = glob($targetDirectory . '/*.md');
        if ($files === false) {
            return [];
        }

        $synced = [];
        foreach ($files as $path) {
            $contents = file_get_contents($path);
            if ($contents !== false && Header::parse($contents) !== null) {
                $synced[] = basename($path);
            }
        }

        return $synced;
    }
}
