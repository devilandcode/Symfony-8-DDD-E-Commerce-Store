<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Output;

use App\Ordering\Domain\Enum\OrderStatus;

final readonly class OrderListPageDTO
{
    /** @param list<OrderListItemDTO> $orders */
    public function __construct(
        public array $orders,
        public int $page,
        public int $pageCount,
        public int $totalCount,
        public ?OrderStatus $status,
    ) {
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->pageCount;
    }
}
