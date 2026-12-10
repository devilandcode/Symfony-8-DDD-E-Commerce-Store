<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\AddToFavorites;

use App\Favorite\Application\FrontUseCases\Exception\ProductNotFavoritableException;
use App\Favorite\Application\FrontUseCases\Exception\ProductNotFoundException;
use App\Favorite\Application\FrontUseCases\Input\FavoriteProductDTO;
use App\Favorite\Application\FrontUseCases\Output\FavoriteSummaryDTO;
use App\Favorite\Application\Interface\FavoritableProductProviderInterface;
use App\Favorite\Application\Interface\FavoriteOwnerProviderInterface;
use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;
use App\Shared\Application\TransactionInterface;

final readonly class AddToFavoritesHandler
{
    public function __construct(
        private FavoriteRepositoryInterface $favorites,
        private FavoriteOwnerProviderInterface $ownerProvider,
        private FavoritableProductProviderInterface $productProvider,
        private TransactionInterface $transaction,
    ) {
    }

    /**
     * @throws ProductNotFoundException
     * @throws ProductNotFavoritableException
     */
    public function __invoke(FavoriteProductDTO $data): FavoriteSummaryDTO
    {
        $product = $this->productProvider->find($data->productId)
            ?? throw ProductNotFoundException::withId($data->productId);

        if (!$product->canBeFavorited()) {
            throw ProductNotFavoritableException::withId($data->productId);
        }

        $owner = $this->ownerProvider->resolveCurrent();

        return $this->transaction->run(function () use ($product, $owner): FavoriteSummaryDTO {
            $now = new \DateTimeImmutable();
            $favorite = $this->favorites->lockByOwner($owner) ?? Favorite::create($owner, $now);

            $favorite->addProduct($product->id, $now);
            $this->favorites->save($favorite);

            return new FavoriteSummaryDTO($favorite->count(), $favorite->getProductIds());
        });
    }
}
