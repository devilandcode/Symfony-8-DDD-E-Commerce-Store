<?php

declare(strict_types=1);

namespace App\Tests\Favorite\Double;

use App\Favorite\Application\Interface\FavoriteOwnerProviderInterface;
use App\Favorite\Domain\ValueObject\FavoriteOwner;

final class FakeOwnerProvider implements FavoriteOwnerProviderInterface
{
    public int $resolveCalls = 0;

    public function __construct(public ?FavoriteOwner $current)
    {
    }

    public function findCurrent(): ?FavoriteOwner
    {
        return $this->current;
    }

    public function resolveCurrent(): FavoriteOwner
    {
        ++$this->resolveCalls;

        return $this->current ?? throw new \LogicException('No owner.');
    }
}
