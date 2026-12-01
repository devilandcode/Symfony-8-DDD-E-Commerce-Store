<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Output;

use App\Ordering\Domain\Enum\OrderStatus;

final readonly class OrderListItemDTO
{
    public function __construct(
        public int $id,
        public string $number,
        public OrderStatus $status,
        public string $customerName,
        public string $email,
        public string $phone,
        public string $pickupPointName,
        public int $totalMinorUnits,
        public string $currencyCode,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
