<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Application\Order\AdminUseCases\Output\OrderListItemDTO;
use App\Ordering\Domain\Enum\OrderStatus;

/** Read model for the admin order list: newest first, without hydrating aggregates. */
interface OrderListQueryInterface
{
    public function count(?OrderStatus $status): int;

    /** @return list<OrderListItemDTO> */
    public function find(?OrderStatus $status, int $offset, int $limit): array;
}
