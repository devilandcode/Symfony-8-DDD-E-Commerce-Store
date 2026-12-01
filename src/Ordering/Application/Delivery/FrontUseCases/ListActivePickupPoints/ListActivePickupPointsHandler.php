<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\FrontUseCases\ListActivePickupPoints;

use App\Ordering\Application\Delivery\FrontUseCases\Output\PickupPointViewDTO;
use App\Ordering\Domain\Entity\Delivery;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;

final readonly class ListActivePickupPointsHandler
{
    public function __construct(private DeliveryRepositoryInterface $deliveries)
    {
    }

    /** @return list<PickupPointViewDTO> */
    public function __invoke(): array
    {
        return array_map(
            static fn (Delivery $delivery): PickupPointViewDTO => new PickupPointViewDTO(
                (int) $delivery->getId(),
                $delivery->getName(),
                $delivery->getAddress(),
            ),
            $this->deliveries->findActiveOrdered(),
        );
    }
}
