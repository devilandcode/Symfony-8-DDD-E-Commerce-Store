<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Output\OrderableProductDTO;

/** Catalog stock kept in memory; it mirrors the locking contract by recording which ids were locked. */
final class FakeCatalogStock implements CatalogStockInterface
{
    /** @var array<int, OrderableProductDTO> */
    private array $products = [];

    /** @var array<int, int> */
    public array $stock = [];

    /** @var list<list<int>> */
    public array $lockCalls = [];

    public function add(
        int $id,
        int $priceMinorUnits,
        int $stock,
        ?int $oldPriceMinorUnits = null,
        string $currencyCode = 'USD',
        bool $isActive = true,
    ): self {
        $this->products[$id] = new OrderableProductDTO(
            $id,
            'Product '.$id,
            'product-'.$id,
            $priceMinorUnits,
            $oldPriceMinorUnits,
            $currencyCode,
            $stock,
            $isActive,
        );
        $this->stock[$id] = $stock;

        return $this;
    }

    public function changePrice(int $id, int $priceMinorUnits): void
    {
        $product = $this->products[$id];
        $this->products[$id] = new OrderableProductDTO(
            $product->id,
            $product->title,
            $product->slug,
            $priceMinorUnits,
            $product->oldPriceMinorUnits,
            $product->currencyCode,
            $product->availableUnits,
            $product->isActive,
        );
    }

    public function lockForOrder(array $productIds): array
    {
        $this->lockCalls[] = array_values($productIds);

        $locked = [];
        foreach ($productIds as $id) {
            if (isset($this->products[$id])) {
                $product = $this->products[$id];
                $locked[$id] = new OrderableProductDTO(
                    $product->id,
                    $product->title,
                    $product->slug,
                    $product->priceMinorUnits,
                    $product->oldPriceMinorUnits,
                    $product->currencyCode,
                    $this->stock[$id],
                    $product->isActive,
                );
            }
        }

        return $locked;
    }

    public function withdraw(int $productId, int $units): void
    {
        if (!isset($this->stock[$productId])) {
            throw ProductUnavailableException::withId($productId);
        }

        if ($this->stock[$productId] < $units) {
            throw InsufficientStockException::forProduct($this->products[$productId]->title, $units, $this->stock[$productId]);
        }

        $this->stock[$productId] -= $units;
    }

    public function restock(int $productId, int $units): void
    {
        $this->stock[$productId] = ($this->stock[$productId] ?? 0) + $units;
    }
}
