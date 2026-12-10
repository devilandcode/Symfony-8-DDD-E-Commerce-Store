<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\GetFavoriteSummary;

use App\Favorite\Application\FrontUseCases\Output\FavoriteSummaryDTO;
use App\Favorite\Application\Interface\FavoriteOwnerProviderInterface;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;

final readonly class GetFavoriteSummaryHandler
{
    public function __construct(
        private FavoriteRepositoryInterface $favorites,
        private FavoriteOwnerProviderInterface $ownerProvider,
    ) {
    }

    public function __invoke(): FavoriteSummaryDTO
    {
        $owner = $this->ownerProvider->findCurrent();
        $favorite = null === $owner ? null : $this->favorites->findByOwner($owner);

        return null === $favorite
            ? FavoriteSummaryDTO::empty()
            : new FavoriteSummaryDTO($favorite->count(), $favorite->getProductIds());
    }
}
