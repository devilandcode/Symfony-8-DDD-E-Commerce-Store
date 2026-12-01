<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\Input;

final readonly class UpdateOrderDetailsDTO
{
    public function __construct(
        public int $orderId,
        public string $firstName,
        public string $lastName,
        public string $phone,
        public string $email,
        public int $deliveryId,
        public ?string $comment,
    ) {
    }
}
