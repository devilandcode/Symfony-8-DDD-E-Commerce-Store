<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\ListDeliveries;

use App\Ordering\Application\Delivery\AdminUseCases\Output\DeliveryViewDTO;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;

final readonly class ListDeliveriesHandler
{
    public function __construct(private DeliveryRepositoryInterface $deliveries)
    {
    }

    /** @return list<DeliveryViewDTO> */
    public function __invoke(): array
    {
        return array_map(DeliveryViewDTO::fromDelivery(...), $this->deliveries->findAllOrdered());
    }
}
