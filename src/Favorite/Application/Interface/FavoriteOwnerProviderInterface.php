<?php

declare(strict_types=1);

namespace App\Favorite\Application\Interface;

use App\Favorite\Domain\ValueObject\FavoriteOwner;

interface FavoriteOwnerProviderInterface
{
    /** Returns the current visitor's owner identity, or null when none was established yet (read-only, no side effects). */
    public function findCurrent(): ?FavoriteOwner;

    /** Returns the current owner identity, establishing a new guest identity when needed. */
    public function resolveCurrent(): FavoriteOwner;
}
