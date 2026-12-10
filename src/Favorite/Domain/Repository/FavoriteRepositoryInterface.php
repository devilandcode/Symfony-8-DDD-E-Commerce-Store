<?php

declare(strict_types=1);

namespace App\Favorite\Domain\Repository;

use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\ValueObject\FavoriteOwner;

interface FavoriteRepositoryInterface
{
    public function findByOwner(FavoriteOwner $owner): ?Favorite;

    /** Loads the favorite list and locks its row until the surrounding transaction ends. */
    public function lockByOwner(FavoriteOwner $owner): ?Favorite;

    public function save(Favorite $favorite): void;
}
