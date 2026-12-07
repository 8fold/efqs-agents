<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use RuntimeException;

/**
 * Builds the canonical filename => payload maps for each sync surface.
 */
final class Sources
{
    /**
     * The docs surface: every Markdown file in the package's docs/ keeps its
     * filename under the consumer's docs/8fold/ directory.
     *
     * @return array<string, string>
     */
    public static function docs(string $packageRoot): array
    {
        return self::flatMarkdown($packageRoot . '/docs');
    }

    /**
     * The instructions surface: each convention's instructions.md becomes
     * 8fold-<Convention>.instructions.md in the consumer's instruction
     * directory, and each package-level operational instruction
     * (instructions/<name>.md) becomes 8fold-<name>.instructions.md (flat
     * with a prefix; nested instruction directories are not guaranteed to
     * load). A collision between the two source sets is a build error.
     *
     * @return array<string, string>
     */
    public static function instructions(string $packageRoot): array
    {
        $files = glob($packageRoot . '/conventions/*/instructions.md');
        if ($files === false) {
            throw new RuntimeException('Unable to read conventions under: ' . $packageRoot);
        }

        $canonical = [];
        foreach ($files as $path) {
            $convention = basename(dirname($path));
            $canonical['8fold-' . $convention . '.instructions.md'] = self::read($path);
        }

        $operational = glob($packageRoot . '/instructions/*.md');
        if ($operational === false) {
            throw new RuntimeException('Unable to read instructions under: ' . $packageRoot);
        }

        $taken = array_change_key_case($canonical, CASE_LOWER);
        foreach ($operational as $path) {
            $name = '8fold-' . basename($path);
            if (array_key_exists(strtolower($name), $taken)) {
                throw new RuntimeException('Instruction name collision: ' . $name);
            }
            $canonical[$name] = self::read($path);
        }

        return $canonical;
    }

    /**
     * @return array<string, string>
     */
    private static function flatMarkdown(string $directory): array
    {
        $files = glob($directory . '/*.md');
        if ($files === false) {
            throw new RuntimeException('Unable to read sync source: ' . $directory);
        }

        $canonical = [];
        foreach ($files as $path) {
            $canonical[basename($path)] = self::read($path);
        }

        return $canonical;
    }

    private static function read(string $path): string
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read canonical file: ' . $path);
        }

        return $contents;
    }
}
