<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

/**
 * The consumer's content map: an optional "extra"."efqs-agents" section in
 * the consuming repository's composer.json choosing which canonical files
 * each sync surface takes:
 *
 *     "extra": {
 *         "efqs-agents": {
 *             "docs": {
 *                 "include": ["glossary.md"],
 *                 "exclude": ["git-workflow-and-change-classification.md"]
 *             },
 *             "instructions": { "exclude": ["8fold-ClassesMustBeFinal.instructions.md"] }
 *         }
 *     }
 *
 * A file syncs when it is not excluded and — when an include list is present
 * — included. Exclusion is policy: excluded files are skipped even under
 * --force, and an excluded file already synced locally is left in place
 * rather than swept as stale (exclusion means "not managed by sync", not
 * "delete"). With no config at all, every surface syncs everything.
 */
final class Config
{
    private const array SURFACES = ['docs', 'instructions'];

    private const array OPTIONS = ['include', 'exclude'];

    /**
     * @param array<string, array{include: list<string>|null, exclude: list<string>}> $surfaces
     * @param list<string> $warnings config defects reported on every run
     */
    private function __construct(
        private readonly array $surfaces,
        private readonly array $warnings,
    ) {
    }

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
     * @param array<string, string> $canonical upstream filename => payload
     * @return array<string, string>
     */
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
     * @return list<string>
     */
    public function excludedNames(string $surface): array
    {
        return $this->surfaces[$surface]['exclude'] ?? [];
    }

    /**
     * Warnings about the config's relationship to the upstream file set:
     * listed names no upstream file provides, and — when an include list is
     * present — upstream files covered by neither list, so a static include
     * list cannot silently miss new upstream content.
     *
     * @param array<string, string> $upstream upstream filename => payload
     * @return list<string>
     */
    public function diagnostics(string $surface, array $upstream): array
    {
        $include = $this->surfaces[$surface]['include'] ?? [];
        $exclude = $this->surfaces[$surface]['exclude'] ?? [];

        $warnings = [];
        foreach (array_merge($include, $exclude) as $name) {
            if (array_key_exists($name, $upstream) === false) {
                $warnings[] = 'extra.efqs-agents.' . $surface . ' lists unknown file "' . $name . '"';
            }
        }

        $hasInclude = ($this->surfaces[$surface]['include'] ?? null) !== null;
        if ($hasInclude) {
            foreach (array_keys($upstream) as $name) {
                $covered = in_array($name, $include, true) || in_array($name, $exclude, true);
                if ($covered === false) {
                    $warnings[] = 'unlisted upstream file "' . $name
                        . '" (add it to include or exclude in extra.efqs-agents.' . $surface . ')';
                }
            }
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return array{0: array{include: list<string>|null, exclude: list<string>}, 1: list<string>}
     */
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
            if ($option === 'include') {
                $surface = ['include' => $names, 'exclude' => $surface['exclude']];
                continue;
            }

            $surface = ['include' => $surface['include'], 'exclude' => $names];
        }

        return [$surface, $warnings];
    }
}
