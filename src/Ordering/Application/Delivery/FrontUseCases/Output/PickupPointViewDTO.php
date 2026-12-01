<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\FrontUseCases\Output;

final readonly class PickupPointViewDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $address,
    ) {
    }
}
