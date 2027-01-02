<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Eightfold\EfqsContracts\Callables\Query;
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
    #[Query]
    public static function docs(string $packageRoot): array
    {
        return self::flatMarkdown($packageRoot . '/docs');
    }

    /**
     * The instructions surface, keyed by stable slug rather than derived
     * filename: each convention's instructions.md keys under its convention
     * directory name (the slug consumers list in extra.efqs-agents config),
     * and each package-level operational instruction (instructions/<name>.md)
     * keys under <name>. Filenames stay derived (8fold-<Slug>.instructions.md,
     * flat with a prefix; nested instruction directories are not guaranteed
     * to load). A filename collision between the two source sets is a build
     * error.
     *
     * @return array<string, array{filename: string, payload: string, origin: 'convention'|'operational'}>
     */
    #[Query]
    public static function instructions(string $packageRoot): array
    {
        $files = glob($packageRoot . '/conventions/*/instructions.md');
        if ($files === false) {
            throw new RuntimeException('Unable to read conventions under: ' . $packageRoot);
        }

        $canonical = [];
        foreach ($files as $path) {
            $slug = basename(dirname($path));
            $canonical[$slug] = [
                'filename' => '8fold-' . $slug . '.instructions.md',
                'payload' => self::read($path),
                'origin' => 'convention',
            ];
        }

        $operational = glob($packageRoot . '/instructions/*.md');
        if ($operational === false) {
            throw new RuntimeException('Unable to read instructions under: ' . $packageRoot);
        }

        $taken = [];
        foreach ($canonical as $entry) {
            $taken[strtolower($entry['filename'])] = true;
        }

        foreach ($operational as $path) {
            $slug = preg_replace('/(\.instructions)?\.md$/', '', basename($path));
            if ($slug === null) {
                throw new RuntimeException('Unable to derive an instruction slug from: ' . $path);
            }

            $filename = '8fold-' . $slug . '.instructions.md';
            if (array_key_exists(strtolower($filename), $taken)) {
                throw new RuntimeException('Instruction name collision: ' . $filename);
            }

            $canonical[$slug] = [
                'filename' => $filename,
                'payload' => self::read($path),
                'origin' => 'operational',
            ];
        }

        return $canonical;
    }

    /**
     * @return array<string, string>
     */
    #[Query]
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

    #[Query]
    private static function read(string $path): string
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read canonical file: ' . $path);
        }

        return $contents;
    }
}
