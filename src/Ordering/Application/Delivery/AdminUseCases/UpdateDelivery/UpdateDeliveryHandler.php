<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\UpdateDelivery;

use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryNotFoundException;
use App\Ordering\Application\Delivery\AdminUseCases\Input\DeliveryDataDTO;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use App\Shared\Application\FlusherInterface;

final readonly class UpdateDeliveryHandler
{
    public function __construct(
        private DeliveryRepositoryInterface $deliveries,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(int $id, DeliveryDataDTO $data): void
    {
        $now = new \DateTimeImmutable();
        $delivery = $this->deliveries->findById($id) ?? throw DeliveryNotFoundException::withId($id);

        $delivery->update($data->name, $data->address, $data->position, $now);
        $data->isActive ? $delivery->activate($now) : $delivery->deactivate($now);

        $this->deliveries->save($delivery);
        $this->flusher->commit();
    }
}
