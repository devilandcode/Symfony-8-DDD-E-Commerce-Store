<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Input;

final readonly class UpdateOrderItemsDTO
{
    /**
     * @param array<int, int> $quantities  new quantity per product id already in the order; 0 removes the item
     * @param int|null        $addProductId product to add at its current catalog price (or to increase when present)
     */
    public function __construct(
        public int $orderId,
        public array $quantities,
        public ?int $addProductId = null,
        public int $addQuantity = 1,
    ) {
    }
}
