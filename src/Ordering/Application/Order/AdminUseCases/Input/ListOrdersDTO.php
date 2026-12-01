<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Input;

use App\Ordering\Domain\Enum\OrderStatus;

final readonly class ListOrdersDTO
{
    public function __construct(
        public int $page = 1,
        public ?OrderStatus $status = null,
    ) {
    }
}
