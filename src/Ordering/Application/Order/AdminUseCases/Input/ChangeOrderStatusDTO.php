<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Input;

use App\Ordering\Domain\Enum\OrderStatus;

final readonly class ChangeOrderStatusDTO
{
    public function __construct(
        public int $orderId,
        public OrderStatus $status,
    ) {
    }
}
