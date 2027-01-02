<?php

declare(strict_types=1);

namespace Eightfold\EfqsAgents\Sync;

use Composer\InstalledVersions;
use Eightfold\EfqsContracts\Callables\Query;

/**
 * Resolves the installed package version for sync headers; falls back to
 * 'dev' outside a composer-managed install (for example the monorepo).
 */
final class Version
{
    #[Query]
    public static function current(): string
    {
        if (
            class_exists(InstalledVersions::class)
            && InstalledVersions::isInstalled('8fold/efqs-agents')
        ) {
            $version = InstalledVersions::getPrettyVersion('8fold/efqs-agents');
            if (is_string($version)) {
                return $version;
            }
        }

        return 'dev';
    }
}
