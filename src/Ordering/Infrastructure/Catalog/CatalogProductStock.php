<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Catalog;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Exception\InsufficientStockException as CatalogInsufficientStockException;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Output\OrderableProductDTO;

/**
 * Ordering's adapter to Catalog stock. Rows are locked with SELECT ... FOR UPDATE through the Catalog repository and
 * stock only changes through the Product aggregate's own methods, which guard the non-negative balance invariant.
 */
final readonly class CatalogProductStock implements CatalogStockInterface
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    public function lockForOrder(array $productIds): array
    {
        return array_map($this->toDto(...), $this->products->lockByIds($productIds));
    }

    public function withdraw(int $productId, int $units): void
    {
        $product = $this->locked($productId);

        try {
            $product->decreaseStock($units, new \DateTime());
        } catch (CatalogInsufficientStockException) {
            throw InsufficientStockException::forProduct($product->getTitle(), $units, $product->getBalance()->getUnits());
        }
    }

    public function restock(int $productId, int $units): void
    {
        $this->locked($productId)->increaseStock($units, new \DateTime());
    }

    /**
     * Returns the instance locked and refreshed by lockForOrder(). Locking it again would refresh it from the database
     * and discard the stock changes made earlier in the same transaction.
     */
    private function locked(int $productId): Product
    {
        return $this->products->findById($productId) ?? throw ProductUnavailableException::withId($productId);
    }

    private function toDto(Product $product): OrderableProductDTO
    {
        return new OrderableProductDTO(
            (int) $product->getId(),
            $product->getTitle(),
            $product->getSlug()->toString(),
            $product->getPrice()->getMinorUnits(),
            $product->getOldPrice()?->getMinorUnits(),
            $product->getPrice()->getCurrencyCode(),
            $product->getBalance()->getUnits(),
            $product->isActive(),
        );
    }
}
