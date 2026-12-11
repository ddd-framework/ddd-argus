<?php

declare(strict_types=1);

namespace DDD\Tests\Argus;

use DDD\Domain\Base\Repo\Argus\Utils\ArgusCache;
use DDD\Domain\Base\Repo\DB\Doctrine\EntityManagerFactory;
use DDD\Tests\Argus\Support\InMemoryRecordingCache;
use PHPUnit\Framework\TestCase;

/**
 * Argus cache keys carry the active database scope: an answer cached for one tenant database is never served to
 * another. Without an active scope every key is byte-identical to before.
 */
class ArgusCacheScopedKeyTest extends TestCase
{
    protected function setUp(): void
    {
        InMemoryRecordingCache::installForArgusCacheGroups();
    }

    protected function tearDown(): void
    {
        EntityManagerFactory::setActiveScope(null);
        InMemoryRecordingCache::uninstall();
    }

    public function testWithoutAScopeTheKeyIsUnchanged(): void
    {
        self::assertSame('ArgusCache__' . md5(APP_ROOT_DIR . '_' . 'entity_42'), ArgusCache::getCacheKey('entity_42'));
    }

    public function testTwoScopesGiveDistinctKeys(): void
    {
        $unscopedKey = ArgusCache::getCacheKey('entity_42');
        EntityManagerFactory::setActiveScope('TENANT_A');
        $tenantAKey = ArgusCache::getCacheKey('entity_42');
        EntityManagerFactory::setActiveScope('TENANT_B');
        $tenantBKey = ArgusCache::getCacheKey('entity_42');
        EntityManagerFactory::setActiveScope('TENANT_B', 'g2');
        $tenantBNextGenerationKey = ArgusCache::getCacheKey('entity_42');

        self::assertCount(4, array_unique([$unscopedKey, $tenantAKey, $tenantBKey, $tenantBNextGenerationKey]));
        self::assertMatchesRegularExpression('/^ArgusCache__[0-9a-f]{32}$/', $tenantAKey, 'no reserved characters');
    }

    public function testAnEntryOfOneScopeIsNotReadInAnother(): void
    {
        EntityManagerFactory::setActiveScope('TENANT_A');
        ArgusCache::set('entity_42', '{"tenant":"a"}', 600);
        self::assertSame('{"tenant":"a"}', ArgusCache::get('entity_42')?->data);

        EntityManagerFactory::setActiveScope('TENANT_B');
        self::assertNull(ArgusCache::get('entity_42'));
    }
}
