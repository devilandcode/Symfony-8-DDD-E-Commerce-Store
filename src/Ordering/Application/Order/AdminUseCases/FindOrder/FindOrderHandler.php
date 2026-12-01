<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\FindOrder;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Output\OrderDetailsDTO;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;

final readonly class FindOrderHandler
{
    public function __construct(private OrderRepositoryInterface $orders)
    {
    }

    public function __invoke(int $id): OrderDetailsDTO
    {
        $order = $this->orders->findById($id) ?? throw OrderNotFoundException::create();

        return OrderDetailsDTO::fromOrder($order);
    }
}
