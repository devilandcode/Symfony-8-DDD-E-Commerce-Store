<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Repository;

use App\Ordering\Domain\Entity\Delivery;

interface DeliveryRepositoryInterface
{
    public function findById(int $id): ?Delivery;

    /** @return list<Delivery> all pickup points by position, then name */
    public function findAllOrdered(): array;

    /** @return list<Delivery> active pickup points by position, then name */
    public function findActiveOrdered(): array;

    public function save(Delivery $delivery): void;

    public function remove(Delivery $delivery): void;
}
