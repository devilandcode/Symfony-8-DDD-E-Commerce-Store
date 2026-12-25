<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure\Catalog;

use App\Cart\Application\FrontUseCases\Output\PurchasableProductDTO;
use App\Cart\Application\Interface\PurchasableProductProviderInterface;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;

final readonly class CatalogPurchasableProductProvider implements PurchasableProductProviderInterface
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    public function find(int $productId): ?PurchasableProductDTO
    {
        return $this->toDto($productId, $this->productRepository->findById($productId));
    }

    public function lock(int $productId): ?PurchasableProductDTO
    {
        return $this->toDto($productId, $this->productRepository->lockById($productId));
    }

    private function toDto(int $productId, ?Product $product): ?PurchasableProductDTO
    {
        return null === $product
            ? null
            : new PurchasableProductDTO($productId, $product->isActive(), $product->getBalance()->getUnits());
    }
}
