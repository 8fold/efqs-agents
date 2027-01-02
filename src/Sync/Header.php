<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsContracts\Callables\Query;

/**
 * The sync state record carried inside each synced file: one HTML comment on
 * the first line, holding the source package, its version, and the sha1 of
 * the payload (the file's content with the header line removed). The header
 * is the entire sync state; no sidecar files exist.
 */
final class Header
{
    private const string PACKAGE = '8fold/efqs-agents';

    private const string PATTERN = '/^<!-- Synced from 8fold\/efqs-agents (\S+) \(sha256:([0-9a-f]{64})\)\./';

    /**
     * Wraps canonical content in its sync header.
     */
    #[Factory]
    public static function wrap(string $payload, string $version): string
    {
        return '<!-- Synced from ' . self::PACKAGE . ' ' . $version
            . ' (sha256:' . self::hash($payload) . ').'
            . ' Do not edit; run vendor/bin/efqs to re-sync. -->'
            . "\n\n" . $payload;
    }

    /**
     * Splits a synced file into its recorded hash and payload. Returns null
     * when the file carries no sync header (a consumer-owned file).
     *
     * @return array{hash: string, payload: string}|null
     */
    #[Query]
    public static function parse(string $contents): ?array
    {
        $firstLine = strtok($contents, "\n");
        if ($firstLine === false || preg_match(self::PATTERN, $firstLine, $matches) !== 1) {
            return null;
        }

        $payload = substr($contents, strlen($firstLine) + 1);
        if (str_starts_with($payload, "\n")) {
            $payload = substr($payload, 1);
        }

        return ['hash' => $matches[2], 'payload' => $payload];
    }

    #[Query]
    public static function hash(string $payload): string
    {
        return hash('sha256', $payload);
    }
}
