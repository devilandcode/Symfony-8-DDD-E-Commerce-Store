<?php

declare(strict_types=1);

namespace App\Favorite\Infrastructure\Catalog;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Favorite\Application\FrontUseCases\Output\FavoritableProductDTO;
use App\Favorite\Application\Interface\FavoritableProductProviderInterface;

final readonly class CatalogFavoritableProductProvider implements FavoritableProductProviderInterface
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function find(int $productId): ?FavoritableProductDTO
    {
        $product = $this->products->findById($productId);

        return null === $product
            ? null
            : new FavoritableProductDTO($productId, $product->isVisible());
    }
}
