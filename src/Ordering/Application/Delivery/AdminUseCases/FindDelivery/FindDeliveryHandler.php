<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\FindDelivery;

use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryNotFoundException;
use App\Ordering\Application\Delivery\AdminUseCases\Output\DeliveryViewDTO;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;

final readonly class FindDeliveryHandler
{
    public function __construct(private DeliveryRepositoryInterface $deliveries)
    {
    }

    public function __invoke(int $id): DeliveryViewDTO
    {
        return DeliveryViewDTO::fromDelivery(
            $this->deliveries->findById($id) ?? throw DeliveryNotFoundException::withId($id),
        );
    }
}
