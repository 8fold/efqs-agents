<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsContracts\Callables\Query;

/**
 * The convention slugs a consumer registers with the analyzers, read back
 * from its phpstan.neon (Eightfold\EfqsRules\<Slug>\PHPStanRule services) and
 * phpcs.xml (EfqsPHPCS.<Category>.<Slug> rule refs). The cross-check turns
 * the triple registration — analyzer rules, sniffs, synced instructions —
 * into an adoption audit: warnings only, never failures. A consumer with no
 * analyzer registrations at all still gets the second direction — every
 * synced convention instruction warns as unenforced.
 */
final class AnalyzerRegistrations
{
    /**
     * @return list<string>
     */
    #[Query]
    public static function slugs(string $targetRoot): array
    {
        $slugs = [];

        $neon = self::read($targetRoot . '/phpstan.neon');
        if ($neon !== null) {
            preg_match_all('/Eightfold\\\\EfqsRules\\\\([A-Za-z0-9]+)\\\\PHPStanRule/', $neon, $matches);
            $slugs = array_merge($slugs, $matches[1]);
        }

        $xml = self::read($targetRoot . '/phpcs.xml');
        if ($xml !== null) {
            preg_match_all('/EfqsPHPCS\.[A-Za-z0-9]+\.([A-Za-z0-9]+)/', $xml, $matches);
            $slugs = array_merge($slugs, $matches[1]);
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Warns when an analyzer-registered convention has no synced instruction
     * (and is not explicitly excluded), and when a synced convention
     * instruction has no registered analyzer. Operational instructions have
     * no analyzer by design and are out of scope. When the consumer has no
     * analyzer registrations at all there is nothing to audit against.
     *
     * @param array<string, array{filename: string, payload: string, origin: string}> $upstreamBySlug
     * @param list<string> $include
     * @param list<string> $exclude
     * @return list<string>
     */
    #[Query]
    public static function crossCheck(
        string $targetRoot,
        array $upstreamBySlug,
        array $include,
        array $exclude
    ): array {
        $registered = self::slugs($targetRoot);

        $warnings = [];
        foreach ($registered as $slug) {
            $acknowledged = (in_array($slug, $include, true)) || (in_array($slug, $exclude, true));
            if (($acknowledged === false) && (array_key_exists($slug, $upstreamBySlug))) {
                $warnings[] = 'analyzer cross-check: convention "' . $slug
                    . '" is registered in phpstan.neon or phpcs.xml but its instruction is not synced'
                    . ' (add its slug to extra.efqs-agents.instructions.include or exclude)';
            }
        }

        foreach ($include as $slug) {
            $entry = $upstreamBySlug[$slug] ?? null;
            if (
                ($entry !== null)
                && ($entry['origin'] === 'convention')
                && (in_array($slug, $registered, true) === false)
            ) {
                $warnings[] = 'analyzer cross-check: instruction "' . $slug
                    . '" syncs but no analyzer rule for it is registered in phpstan.neon or phpcs.xml';
            }
        }

        return $warnings;
    }

    #[Query]
    private static function read(string $path): ?string
    {
        if (is_file($path) === false) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        return $contents;
    }
}
