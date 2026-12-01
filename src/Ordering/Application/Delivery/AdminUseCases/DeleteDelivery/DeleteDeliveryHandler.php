<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\DeleteDelivery;

use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryInUseException;
use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryNotFoundException;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Shared\Application\FlusherInterface;

/** Hard-deletes a pickup point that no order references; referenced ones must be deactivated instead. */
final readonly class DeleteDeliveryHandler
{
    public function __construct(
        private DeliveryRepositoryInterface $deliveries,
        private OrderRepositoryInterface $orders,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(int $id): void
    {
        $delivery = $this->deliveries->findById($id) ?? throw DeliveryNotFoundException::withId($id);

        if ($this->orders->existsWithDelivery($id)) {
            throw DeliveryInUseException::withId($id);
        }

        $this->deliveries->remove($delivery);
        $this->flusher->commit();
    }
}
