<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\Output;

use App\Ordering\Domain\Entity\Delivery;

final readonly class DeliveryViewDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $address,
        public int $position,
        public bool $isActive,
    ) {
    }

    public static function fromDelivery(Delivery $delivery): self
    {
        return new self(
            $delivery->getId() ?? throw new \LogicException('Only a persisted pickup point can be viewed.'),
            $delivery->getName(),
            $delivery->getAddress(),
            $delivery->getPosition(),
            $delivery->isActive(),
        );
    }
}
