<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\OrderNumber;

final class InMemoryOrderRepository implements OrderRepositoryInterface
{
    /** @var array<int, Order> */
    public array $orders = [];

    /** @var list<int> */
    public array $lockedIds = [];

    /** @var list<string> */
    public array $takenNumbers = [];

    public function findById(int $id): ?Order
    {
        return $this->orders[$id] ?? null;
    }

    public function lockById(int $id): ?Order
    {
        $this->lockedIds[] = $id;

        return $this->findById($id);
    }

    public function findByAccessTokenHash(string $accessTokenHash): ?Order
    {
        foreach ($this->orders as $order) {
            if ($order->isAccessibleWith($accessTokenHash)) {
                return $order;
            }
        }

        return null;
    }

    public function existsWithNumber(OrderNumber $number): bool
    {
        if (\in_array($number->toString(), $this->takenNumbers, true)) {
            return true;
        }

        foreach ($this->orders as $order) {
            if ($order->getNumber()->toString() === $number->toString()) {
                return true;
            }
        }

        return false;
    }

    public function existsWithDelivery(int $deliveryId): bool
    {
        foreach ($this->orders as $order) {
            if ($order->getPickupPoint()->getDeliveryId() === $deliveryId) {
                return true;
            }
        }

        return false;
    }

    public function save(Order $order): void
    {
        if (null === $order->getId()) {
            (new \ReflectionProperty(Order::class, 'id'))->setValue($order, \count($this->orders) + 1);
        }

        $this->orders[(int) $order->getId()] = $order;
    }
}
