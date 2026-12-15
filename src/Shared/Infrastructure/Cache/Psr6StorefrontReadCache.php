<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Cache;

use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * Fail-safe read cache: a broken cache backend never breaks a read, it only costs a recompute.
 *
 * Invalidation races with concurrent readers are bounded by the pool TTL.
 */
final readonly class Psr6StorefrontReadCache implements StorefrontReadCacheInterface
{
    public function __construct(
        private CacheItemPoolInterface $cacheStorefront,
        private LoggerInterface $logger,
    ) {
    }

    public function get(StorefrontReadCacheKey $key, callable $compute): mixed
    {
        $item = null;

        try {
            $item = $this->cacheStorefront->getItem($key->storageKey());
            if ($item->isHit()) {
                return $item->get();
            }
        } catch (\Throwable $exception) {
            $this->logger->warning('Storefront cache read failed; computing the value.', [
                'key' => $key->value,
                'exception' => $exception,
            ]);
        }

        $value = $compute();

        if (null !== $item) {
            try {
                $item->set($value);
                $this->cacheStorefront->save($item);
            } catch (\Throwable $exception) {
                $this->logger->warning('Storefront cache write failed.', [
                    'key' => $key->value,
                    'exception' => $exception,
                ]);
            }
        }

        return $value;
    }

    public function invalidate(StorefrontReadCacheKey $key): void
    {
        try {
            $this->cacheStorefront->deleteItem($key->storageKey());
        } catch (\Throwable $exception) {
            $this->logger->error('Storefront cache invalidation failed; the entry stays stale until its TTL expires.', [
                'key' => $key->value,
                'exception' => $exception,
            ]);
        }
    }
}
