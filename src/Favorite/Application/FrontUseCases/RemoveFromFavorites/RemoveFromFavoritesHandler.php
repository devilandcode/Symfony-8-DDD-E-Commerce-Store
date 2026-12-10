<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\RemoveFromFavorites;

use App\Favorite\Application\FrontUseCases\Input\FavoriteProductDTO;
use App\Favorite\Application\FrontUseCases\Output\FavoriteSummaryDTO;
use App\Favorite\Application\Interface\FavoriteOwnerProviderInterface;
use App\Favorite\Domain\Exception\ProductNotInFavoritesException;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;
use App\Shared\Application\TransactionInterface;

final readonly class RemoveFromFavoritesHandler
{
    public function __construct(
        private FavoriteRepositoryInterface $favorites,
        private FavoriteOwnerProviderInterface $ownerProvider,
        private TransactionInterface $transaction,
    ) {
    }

    /** @throws ProductNotInFavoritesException */
    public function __invoke(FavoriteProductDTO $data): FavoriteSummaryDTO
    {
        $owner = $this->ownerProvider->findCurrent();
        if (null === $owner) {
            throw ProductNotInFavoritesException::withProductId($data->productId);
        }

        return $this->transaction->run(function () use ($data, $owner): FavoriteSummaryDTO {
            $favorite = $this->favorites->lockByOwner($owner);
            if (null === $favorite) {
                throw ProductNotInFavoritesException::withProductId($data->productId);
            }

            $favorite->removeProduct($data->productId, new \DateTimeImmutable());
            $this->favorites->save($favorite);

            return new FavoriteSummaryDTO($favorite->count(), $favorite->getProductIds());
        });
    }
}
