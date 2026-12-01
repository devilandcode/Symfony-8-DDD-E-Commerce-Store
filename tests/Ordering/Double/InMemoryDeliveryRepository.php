<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Domain\Entity\Delivery;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;

final class InMemoryDeliveryRepository implements DeliveryRepositoryInterface
{
    /** @var array<int, Delivery> */
    public array $deliveries = [];

    public function add(int $id, string $name, string $address, int $position = 0, bool $isActive = true): Delivery
    {
        $delivery = Delivery::create($name, $address, $position, $isActive, new \DateTimeImmutable('2026-01-01'));
        (new \ReflectionProperty(Delivery::class, 'id'))->setValue($delivery, $id);
        $this->deliveries[$id] = $delivery;

        return $delivery;
    }

    public function findById(int $id): ?Delivery
    {
        return $this->deliveries[$id] ?? null;
    }

    public function findAllOrdered(): array
    {
        $deliveries = array_values($this->deliveries);
        usort($deliveries, static fn (Delivery $a, Delivery $b): int => [$a->getPosition(), $a->getId()] <=> [$b->getPosition(), $b->getId()]);

        return $deliveries;
    }

    public function findActiveOrdered(): array
    {
        return array_values(array_filter($this->findAllOrdered(), static fn (Delivery $delivery): bool => $delivery->isActive()));
    }

    public function save(Delivery $delivery): void
    {
        if (null === $delivery->getId()) {
            (new \ReflectionProperty(Delivery::class, 'id'))->setValue($delivery, \count($this->deliveries) + 1);
        }

        $this->deliveries[(int) $delivery->getId()] = $delivery;
    }

    public function remove(Delivery $delivery): void
    {
        unset($this->deliveries[(int) $delivery->getId()]);
    }
}
