<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\CreateDelivery;

use App\Ordering\Application\Delivery\AdminUseCases\Input\DeliveryDataDTO;
use App\Ordering\Domain\Entity\Delivery;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use App\Shared\Application\FlusherInterface;

final readonly class CreateDeliveryHandler
{
    public function __construct(
        private DeliveryRepositoryInterface $deliveries,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(DeliveryDataDTO $data): int
    {
        $delivery = Delivery::create($data->name, $data->address, $data->position, $data->isActive, new \DateTimeImmutable());

        $this->deliveries->save($delivery);
        $this->flusher->commit();

        return $delivery->getId() ?? throw new \LogicException('The pickup point was not persisted.');
    }
}
