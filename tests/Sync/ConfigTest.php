<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Tests\Sync;

use Eightfold\EfqsAgents\Sync\Config;
use Eightfold\EfqsContracts\SubclassRationale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class ConfigTest extends TestCase
{
    private const array UPSTREAM = [
        'alpha.md' => "# Alpha\n",
        'beta.md' => "# Beta\n",
        'gamma.md' => "# Gamma\n",
    ];

    private string $directory = '';

    protected function tearDown(): void
    {
        $composer = $this->directory . '/composer.json';
        if ($this->directory !== '' && is_dir($this->directory)) {
            if (is_file($composer)) {
                unlink($composer);
            }

            rmdir($this->directory);
        }
    }

    #[Test]
    public function no_composer_json_syncs_everything_without_warnings(): void
    {
        $config = Config::load($this->target());

        parent::assertSame(self::UPSTREAM, $config->filter('docs', self::UPSTREAM));
        parent::assertSame([], $config->excludedNames('docs'));
        parent::assertSame([], $config->warnings());
        parent::assertSame([], $config->diagnostics('docs', self::UPSTREAM));
    }

    #[Test]
    public function an_absent_surface_key_syncs_everything_for_that_surface(): void
    {
        $this->writeComposer('{"extra": {"efqs-agents": {"instructions": {"exclude": ["Beta"]}}}}');

        $config = Config::load($this->target());
        parent::assertSame(self::UPSTREAM, $config->filter('docs', self::UPSTREAM));
        parent::assertSame(['Beta'], $config->excludedNames('instructions'));
    }

    /**
     * @var array<string, array{filename: string, payload: string, origin: string}>
     */
    private const array INSTRUCTION_UPSTREAM = [
        'Alpha' => [
            'filename' => '8fold-Alpha.instructions.md',
            'payload' => "# Alpha\n",
            'origin' => 'convention',
        ],
        'Beta' => [
            'filename' => '8fold-Beta.instructions.md',
            'payload' => "# Beta\n",
            'origin' => 'convention',
        ],
        'graphify' => [
            'filename' => '8fold-graphify.instructions.md',
            'payload' => "# Graph\n",
            'origin' => 'operational',
        ],
    ];

    #[Test]
    public function instructions_sync_nothing_without_an_include_list(): void
    {
        $config = Config::load($this->target());

        parent::assertSame([], $config->filterInstructions(self::INSTRUCTION_UPSTREAM));
        parent::assertSame(
            [
                'instructions sync is strict opt-in: no instruction files sync until'
                . ' their slugs are listed in extra.efqs-agents.instructions.include',
            ],
            $config->diagnostics('instructions', self::INSTRUCTION_UPSTREAM),
        );
    }

    #[Test]
    public function instructions_include_lists_slugs(): void
    {
        $this->writeComposer('{"extra": {"efqs-agents": {"instructions": {"include": ["Alpha"]}}}}');

        $config = Config::load($this->target());
        parent::assertSame(
            ['Alpha' => self::INSTRUCTION_UPSTREAM['Alpha']],
            $config->filterInstructions(self::INSTRUCTION_UPSTREAM),
        );
        parent::assertSame(['Alpha'], $config->includedSlugs());
        parent::assertSame(
            [
                'unlisted upstream slug "Beta" (add it to include or exclude in extra.efqs-agents.instructions)',
                'unlisted upstream slug "graphify"'
                . ' (add it to include or exclude in extra.efqs-agents.instructions)',
            ],
            $config->diagnostics('instructions', self::INSTRUCTION_UPSTREAM),
        );
    }

    #[Test]
    public function filename_form_instruction_entries_warn_and_match_nothing(): void
    {
        $composer = '{"extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["8fold-Alpha.instructions.md"]}}}}';
        $this->writeComposer($composer);

        $config = Config::load($this->target());
        parent::assertSame([], $config->includedSlugs());
        parent::assertSame([], $config->filterInstructions(self::INSTRUCTION_UPSTREAM));
        parent::assertStringContainsString(
            'keyed by slug',
            $config->warnings()[0] ?? '',
        );
    }

    #[Test]
    public function unknown_instruction_slugs_warn(): void
    {
        $composer = '{"extra": {"efqs-agents": {"instructions":'
            . ' {"include": ["Alpha", "Nope"], "exclude": ["Missing"]}}}}';
        $this->writeComposer($composer);

        $diagnostics = Config::load($this->target())->diagnostics('instructions', self::INSTRUCTION_UPSTREAM);
        parent::assertContains('extra.efqs-agents.instructions lists unknown slug "Nope"', $diagnostics);
        parent::assertContains('extra.efqs-agents.instructions lists unknown slug "Missing"', $diagnostics);
    }

    #[Test]
    public function include_limits_the_surface_to_listed_files(): void
    {
        $this->writeComposer('{"extra": {"efqs-agents": {"docs": {"include": ["alpha.md", "beta.md"]}}}}');

        $config = Config::load($this->target());
        parent::assertSame(
            ['alpha.md' => "# Alpha\n", 'beta.md' => "# Beta\n"],
            $config->filter('docs', self::UPSTREAM),
        );
        parent::assertSame(
            ['unlisted upstream file "gamma.md" (add it to include or exclude in extra.efqs-agents.docs)'],
            $config->diagnostics('docs', self::UPSTREAM),
        );
    }

    #[Test]
    public function exclude_removes_files_and_wins_over_include(): void
    {
        $composer = '{"extra": {"efqs-agents": {"docs": {'
            . '"include": ["alpha.md", "beta.md"], "exclude": ["beta.md"]}}}}';
        $this->writeComposer($composer);

        $config = Config::load($this->target());
        parent::assertSame(['alpha.md' => "# Alpha\n"], $config->filter('docs', self::UPSTREAM));
        parent::assertSame(['beta.md'], $config->excludedNames('docs'));
        parent::assertSame(
            ['unlisted upstream file "gamma.md" (add it to include or exclude in extra.efqs-agents.docs)'],
            $config->diagnostics('docs', self::UPSTREAM),
        );
    }

    #[Test]
    public function exclude_alone_syncs_the_rest_without_unlisted_warnings(): void
    {
        $this->writeComposer('{"extra": {"efqs-agents": {"docs": {"exclude": ["gamma.md"]}}}}');

        $config = Config::load($this->target());
        parent::assertSame(
            ['alpha.md' => "# Alpha\n", 'beta.md' => "# Beta\n"],
            $config->filter('docs', self::UPSTREAM),
        );
        parent::assertSame([], $config->diagnostics('docs', self::UPSTREAM));
    }

    #[Test]
    public function listed_names_no_upstream_file_provides_warn(): void
    {
        $composer = '{"extra": {"efqs-agents": {"docs": {'
            . '"include": ["alpha.md", "nope.md"], "exclude": ["missing.md"]}}}}';
        $this->writeComposer($composer);

        $diagnostics = Config::load($this->target())->diagnostics('docs', self::UPSTREAM);
        parent::assertContains('extra.efqs-agents.docs lists unknown file "nope.md"', $diagnostics);
        parent::assertContains('extra.efqs-agents.docs lists unknown file "missing.md"', $diagnostics);
    }

    #[Test]
    public function unknown_keys_warn_and_known_ones_still_apply(): void
    {
        $composer = '{"extra": {"efqs-agents": {'
            . '"docs": {"exclude": ["gamma.md"], "inclde": ["alpha.md"]}, "docz": {}}}}';
        $this->writeComposer($composer);

        $config = Config::load($this->target());
        parent::assertSame(
            ['unknown option "inclde" in extra.efqs-agents.docs', 'unknown key "docz" in extra.efqs-agents'],
            $config->warnings(),
        );
        parent::assertSame(['gamma.md'], $config->excludedNames('docs'));
    }

    #[Test]
    public function invalid_composer_json_warns_and_syncs_everything(): void
    {
        $this->writeComposer('{not json');

        $config = Config::load($this->target());
        parent::assertSame(['composer.json is not valid JSON; syncing everything'], $config->warnings());
        parent::assertSame(self::UPSTREAM, $config->filter('docs', self::UPSTREAM));
    }

    private function writeComposer(string $contents): void
    {
        if (file_put_contents($this->target() . '/composer.json', $contents) === false) {
            throw new RuntimeException('Unable to write the test composer.json.');
        }
    }

    private function target(): string
    {
        if ($this->directory === '') {
            $path = sys_get_temp_dir() . '/efqs-config-' . sodium_bin2hex(random_bytes(6));
            if (mkdir($path, 0755, true) === false) {
                throw new RuntimeException('Unable to create the test directory.');
            }

            $this->directory = $path;
        }

        return $this->directory;
    }
}
