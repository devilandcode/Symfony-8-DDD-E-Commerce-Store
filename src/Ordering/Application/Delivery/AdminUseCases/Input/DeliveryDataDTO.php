<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\Input;

final readonly class DeliveryDataDTO
{
    public function __construct(
        public string $name,
        public string $address,
        public int $position,
        public bool $isActive,
    ) {
    }
}
