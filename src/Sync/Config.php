<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Query;

/**
 * The consumer's content map: an optional "extra"."efqs-agents" section in
 * the consuming repository's composer.json choosing what each sync surface
 * takes:
 *
 *     "extra": {
 *         "efqs-agents": {
 *             "docs": {
 *                 "include": ["glossary.md"],
 *                 "exclude": ["git-workflow-and-change-classification.md"]
 *             },
 *             "instructions": {
 *                 "include": ["ClassesShouldBeStandalone"],
 *                 "exclude": ["graphify"]
 *             }
 *         }
 *     }
 *
 * The docs surface is default-include-all and keyed by filename: a doc syncs
 * when it is not excluded and — when an include list is present — included.
 * Exclusion is policy: excluded docs are skipped even under --force, and an
 * excluded doc already synced locally is left in place rather than swept as
 * stale (exclusion means "not managed by sync", not "delete").
 *
 * The instructions surface is strict opt-in and keyed by slug (the convention
 * directory name, or the operational file's basename without extension):
 * nothing syncs unless its slug is listed in include, because instructions
 * steer the agent on every matching file while docs sit inert until read.
 * Slugs are stable across upstream file renames; filename-form entries
 * ("8fold-<Slug>.instructions.md") are migration defects — warned about and
 * never matched. On this surface exclude is the acknowledgement list: it
 * silences the new-upstream warning for a slug the consumer has decided not
 * to take. Unlisted upstream slugs warn on every run so a static include
 * list cannot silently miss new upstream content.
 */
final class Config
{
    private const array SURFACES = ['docs', 'instructions'];

    private const array OPTIONS = ['include', 'exclude'];

    /**
     * @param array<string, array{include: list<string>|null, exclude: list<string>}> $surfaces
     * @param list<string> $warnings config defects reported on every run
     */
    #[MagicConstruct]
    private function __construct(
        private readonly array $surfaces,
        private readonly array $warnings,
    ) {
    }

    #[Factory]
    public static function load(string $targetRoot): self
    {
        $path = $targetRoot . '/composer.json';
        if (is_file($path) === false) {
            return new self([], []);
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return new self([], ['unable to read composer.json; syncing everything']);
        }

        $decoded = json_decode($contents, true);
        if (is_array($decoded) === false) {
            return new self([], ['composer.json is not valid JSON; syncing everything']);
        }

        $extra = $decoded['extra'] ?? [];
        if (is_array($extra) === false) {
            return new self([], ['"extra" in composer.json is not an object; syncing everything']);
        }

        $section = $extra['efqs-agents'] ?? [];
        if (is_array($section) === false) {
            return new self([], ['"extra"."efqs-agents" is not an object; syncing everything']);
        }

        $warnings = [];
        $surfaces = [];
        foreach ($section as $key => $value) {
            if ((is_string($key) === false) || (in_array($key, self::SURFACES, true) === false)) {
                $warnings[] = 'unknown key "' . $key . '" in extra.efqs-agents';
                continue;
            }

            [$surface, $surfaceWarnings] = self::surface($key, $value);
            $surfaces[$key] = $surface;
            $warnings = array_merge($warnings, $surfaceWarnings);
        }

        return new self($surfaces, $warnings);
    }

    /**
     * The docs surface filter, keyed by filename.
     *
     * @param array<string, string> $canonical upstream filename => payload
     * @return array<string, string>
     */
    #[Query]
    public function filter(string $surface, array $canonical): array
    {
        $include = $this->surfaces[$surface]['include'] ?? null;
        $exclude = $this->surfaces[$surface]['exclude'] ?? [];

        $filtered = [];
        foreach ($canonical as $name => $payload) {
            $listed = ($include === null) || in_array($name, $include, true);
            if (($listed) && (in_array($name, $exclude, true) === false)) {
                $filtered[$name] = $payload;
            }
        }

        return $filtered;
    }

    /**
     * The instructions surface filter, keyed by slug under strict opt-in:
     * an absent include list syncs nothing.
     *
     * @param array<string, array{filename: string, payload: string, origin: string}> $bySlug
     * @return array<string, array{filename: string, payload: string, origin: string}>
     */
    #[Query]
    public function filterInstructions(array $bySlug): array
    {
        $include = $this->surfaces['instructions']['include'] ?? null;
        if ($include === null) {
            return [];
        }

        $filtered = [];
        foreach ($bySlug as $slug => $entry) {
            if (in_array($slug, $include, true)) {
                $filtered[$slug] = $entry;
            }
        }

        return $filtered;
    }

    /**
     * The slugs the consumer includes on the instructions surface (raw list,
     * for the analyzer cross-check and prunable computation).
     *
     * @return list<string>
     */
    #[Query]
    public function includedSlugs(): array
    {
        return $this->surfaces['instructions']['include'] ?? [];
    }

    /**
     * @return list<string>
     */
    #[Query]
    public function excludedNames(string $surface): array
    {
        return $this->surfaces[$surface]['exclude'] ?? [];
    }

    /**
     * Warnings about the config's relationship to the upstream file set:
     * listed names no upstream file provides, and upstream files covered by
     * neither list, so a static include list cannot silently miss new
     * upstream content. The instructions surface is keyed by slug and strict
     * opt-in: with no include list the one warning is the opt-in guidance;
     * with one, every unlisted upstream slug warns.
     *
     * @param array<string, mixed> $upstream upstream filename => payload (docs)
     *     or slug => entry (instructions)
     * @return list<string>
     */
    #[Query]
    public function diagnostics(string $surface, array $upstream): array
    {
        $include = $this->surfaces[$surface]['include'] ?? [];
        $exclude = $this->surfaces[$surface]['exclude'] ?? [];

        $unit = ($surface === 'instructions') ? 'slug' : 'file';
        $warnings = [];
        foreach (array_merge($include, $exclude) as $name) {
            if (array_key_exists($name, $upstream) === false) {
                $warnings[] = 'extra.efqs-agents.' . $surface . ' lists unknown ' . $unit . ' "' . $name . '"';
            }
        }

        $hasInclude = ($this->surfaces[$surface]['include'] ?? null) !== null;
        if (($surface === 'instructions') && ($hasInclude === false)) {
            $warnings[] = 'instructions sync is strict opt-in: no instruction files sync until'
                . ' their slugs are listed in extra.efqs-agents.instructions.include';
            return $warnings;
        }

        if ($hasInclude) {
            foreach (array_keys($upstream) as $name) {
                $covered = in_array($name, $include, true) || in_array($name, $exclude, true);
                if ($covered === false) {
                    $warnings[] = 'unlisted upstream ' . $unit . ' "' . $name
                        . '" (add it to include or exclude in extra.efqs-agents.' . $surface . ')';
                }
            }
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    #[Query]
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return array{0: array{include: list<string>|null, exclude: list<string>}, 1: list<string>}
     */
    #[Query]
    private static function surface(string $name, mixed $value): array
    {
        if (is_array($value) === false) {
            $surface = ['include' => null, 'exclude' => []];
            $warnings = ['extra.efqs-agents.' . $name . ' is not an object; syncing everything for ' . $name];
            return [$surface, $warnings];
        }

        $surface = ['include' => null, 'exclude' => []];
        $warnings = [];
        foreach ($value as $option => $setting) {
            if (in_array($option, self::OPTIONS, true) === false) {
                $warnings[] = 'unknown option "' . $option . '" in extra.efqs-agents.' . $name;
                continue;
            }

            if (is_array($setting) === false) {
                $warnings[] = 'extra.efqs-agents.' . $name . '.' . $option . ' is not a list; ignoring it';
                continue;
            }

            $names = array_values(array_filter($setting, is_string(...)));
            if ($name === 'instructions') {
                [$names, $migrationWarnings] = self::slugEntries($option, $names);
                $warnings = array_merge($warnings, $migrationWarnings);
            }

            if ($option === 'include') {
                $surface = ['include' => $names, 'exclude' => $surface['exclude']];
                continue;
            }

            $surface = ['include' => $surface['include'], 'exclude' => $names];
        }

        return [$surface, $warnings];
    }

    /**
     * Drops filename-form instructions entries with a migration warning for
     * each; instructions config is keyed by slug.
     *
     * @param list<string> $names
     * @return array{0: list<string>, 1: list<string>}
     */
    #[Query]
    private static function slugEntries(string $option, array $names): array
    {
        $kept = [];
        $warnings = [];
        foreach ($names as $entry) {
            if (str_ends_with($entry, '.md')) {
                $warnings[] = 'extra.efqs-agents.instructions.' . $option . ' entry "' . $entry
                    . '" names a filename; instructions config is keyed by slug'
                    . ' ("MagicMethodsMustNotBeCalledDirectly", not'
                    . ' "8fold-MagicMethodsMustNotBeCalledDirectly.instructions.md")'
                    . ' — the entry does not match anything';
                continue;
            }

            $kept[] = $entry;
        }

        return [$kept, $warnings];
    }
}
