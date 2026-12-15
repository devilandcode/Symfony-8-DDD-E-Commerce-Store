<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Cache;

use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Infrastructure\Cache\Psr6StorefrontReadCache;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class Psr6StorefrontReadCacheTest extends TestCase
{
    public function testValueIsComputedOnceAndReused(): void
    {
        $cache = new Psr6StorefrontReadCache(new ArrayAdapter(), $this->createStub(LoggerInterface::class));
        $calls = 0;
        $compute = static function () use (&$calls): array {
            ++$calls;

            return ['a'];
        };

        self::assertSame(['a'], $cache->get(StorefrontReadCacheKey::SiteMenus, $compute));
        self::assertSame(['a'], $cache->get(StorefrontReadCacheKey::SiteMenus, $compute));
        self::assertSame(1, $calls);

        $cache->invalidate(StorefrontReadCacheKey::SiteMenus);
        $cache->get(StorefrontReadCacheKey::SiteMenus, $compute);
        self::assertSame(2, $calls);
    }

    public function testKeysAreVersioned(): void
    {
        self::assertStringEndsWith('.site_menus', StorefrontReadCacheKey::SiteMenus->storageKey());
        self::assertNotSame(StorefrontReadCacheKey::SiteMenus->value, StorefrontReadCacheKey::SiteMenus->storageKey());
    }

    public function testReadFailureFallsBackToComputeAndIsLogged(): void
    {
        $pool = $this->createStub(CacheItemPoolInterface::class);
        $pool->method('getItem')->willThrowException(new \RuntimeException('redis down'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $cache = new Psr6StorefrontReadCache($pool, $logger);

        self::assertSame('fresh', $cache->get(StorefrontReadCacheKey::Settings, static fn (): string => 'fresh'));
    }

    public function testWriteFailureStillReturnsTheComputedValue(): void
    {
        $item = $this->createStub(CacheItemInterface::class);
        $item->method('isHit')->willReturn(false);
        $item->method('set')->willReturnSelf();
        $pool = $this->createStub(CacheItemPoolInterface::class);
        $pool->method('getItem')->willReturn($item);
        $pool->method('save')->willThrowException(new \RuntimeException('redis down'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $cache = new Psr6StorefrontReadCache($pool, $logger);

        self::assertSame('fresh', $cache->get(StorefrontReadCacheKey::Settings, static fn (): string => 'fresh'));
    }

    public function testInvalidationFailureIsLoggedAndNotRethrown(): void
    {
        $pool = $this->createStub(CacheItemPoolInterface::class);
        $pool->method('deleteItem')->willThrowException(new \RuntimeException('redis down'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        (new Psr6StorefrontReadCache($pool, $logger))->invalidate(StorefrontReadCacheKey::MenuCategories);
    }

    public function testExceptionsFromTheComputeCallbackPropagate(): void
    {
        $cache = new Psr6StorefrontReadCache(new ArrayAdapter(), $this->createStub(LoggerInterface::class));

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('database failure');

        $cache->get(StorefrontReadCacheKey::SiteMenus, static function (): never {
            throw new \DomainException('database failure');
        });
    }
}
