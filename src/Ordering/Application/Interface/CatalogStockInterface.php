<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Output\OrderableProductDTO;


interface CatalogStockInterface
{
    /**
     * @param list<int> $productIds
     *
     * @return array<int, OrderableProductDTO> indexed by product id
     */
    public function lockForOrder(array $productIds): array;

    /**
     *
     * @throws InsufficientStockException
     */
    public function withdraw(int $productId, int $units): void;

    public function restock(int $productId, int $units): void;
}
