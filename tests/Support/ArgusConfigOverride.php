<?php

declare(strict_types=1);

namespace DDD\Tests\Argus\Support;

use DDD\Infrastructure\Libs\Config;

/** Sets the `Base.Repo.argus` config of a test and removes it afterwards (Core's setting override for tests) */
class ArgusConfigOverride
{
    public static function apply(array $argusConfig): void
    {
        Config::overrideSettingForTest('Base.Repo.argus', $argusConfig);
    }

    public static function restore(): void
    {
        Config::resetSettingOverridesForTest();
    }
}
