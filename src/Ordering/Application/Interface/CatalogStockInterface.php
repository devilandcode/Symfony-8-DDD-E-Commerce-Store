<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Output\OrderableProductDTO;

/**
 * Anti-corruption port to Catalog stock. Implementations lock product rows (SELECT ... FOR UPDATE) so the stock
 * check and the stock change happen atomically. All methods must be called inside the use case transaction.
 */
interface CatalogStockInterface
{
    /**
     * Locks the products until the transaction ends and returns their current catalog data. Missing ids are absent.
     *
     * @param list<int> $productIds
     *
     * @return array<int, OrderableProductDTO> indexed by product id
     */
    public function lockForOrder(array $productIds): array;

    /**
     * The product must have been locked with lockForOrder() earlier in the same transaction.
     *
     * @throws InsufficientStockException
     */
    public function withdraw(int $productId, int $units): void;

    /** The product must have been locked with lockForOrder() earlier in the same transaction. */
    public function restock(int $productId, int $units): void;
}
