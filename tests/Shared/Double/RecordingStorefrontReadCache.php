<?php

declare(strict_types=1);

namespace App\Tests\Shared\Double;

use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;

final class RecordingStorefrontReadCache implements StorefrontReadCacheInterface
{
    /** @var list<StorefrontReadCacheKey> */
    public array $invalidated = [];

    public function get(StorefrontReadCacheKey $key, callable $compute): mixed
    {
        return $compute();
    }

    public function invalidate(StorefrontReadCacheKey $key): void
    {
        $this->invalidated[] = $key;
    }
}
