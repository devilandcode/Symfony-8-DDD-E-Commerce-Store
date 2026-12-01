<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\ListOrders;

use App\Ordering\Application\Interface\OrderListQueryInterface;
use App\Ordering\Application\Order\AdminUseCases\Input\ListOrdersDTO;
use App\Ordering\Application\Order\AdminUseCases\Output\OrderListPageDTO;

final readonly class ListOrdersHandler
{
    public const int PER_PAGE = 20;

    public function __construct(private OrderListQueryInterface $query)
    {
    }

    public function __invoke(ListOrdersDTO $input): OrderListPageDTO
    {
        $total = $this->query->count($input->status);
        $pageCount = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $input->page), $pageCount);

        return new OrderListPageDTO(
            $this->query->find($input->status, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            $page,
            $pageCount,
            $total,
            $input->status,
        );
    }
}
