<?php

declare(strict_types=1);

namespace App\Tests\Favorite\Double;

use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;
use App\Favorite\Domain\ValueObject\FavoriteOwner;

final class InMemoryFavoriteRepository implements FavoriteRepositoryInterface
{
    /** @var list<Favorite> */
    private array $favorites = [];

    public function findByOwner(FavoriteOwner $owner): ?Favorite
    {
        foreach ($this->favorites as $favorite) {
            if ($favorite->getOwner()->equals($owner)) {
                return $favorite;
            }
        }

        return null;
    }

    public function lockByOwner(FavoriteOwner $owner): ?Favorite
    {
        return $this->findByOwner($owner);
    }

    public function save(Favorite $favorite): void
    {
        if (!\in_array($favorite, $this->favorites, true)) {
            $this->favorites[] = $favorite;
        }
    }

    /** @return list<Favorite> */
    public function all(): array
    {
        return $this->favorites;
    }
}
