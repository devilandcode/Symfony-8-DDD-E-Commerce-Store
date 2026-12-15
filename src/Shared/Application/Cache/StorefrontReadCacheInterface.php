<?php

declare(strict_types=1);

namespace App\Shared\Application\Cache;

interface StorefrontReadCacheInterface
{
    /**
     * @template T
     *
     * @param callable(): T $compute
     *
     * @return T
     */
    public function get(StorefrontReadCacheKey $key, callable $compute): mixed;

    public function invalidate(StorefrontReadCacheKey $key): void;
}
