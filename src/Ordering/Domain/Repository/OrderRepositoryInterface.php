<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Repository;

use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\ValueObject\OrderNumber;

interface OrderRepositoryInterface
{
    public function findById(int $id): ?Order;

    /** Loads the order and locks its row until the surrounding transaction ends. Must run inside a transaction. */
    public function lockById(int $id): ?Order;

    public function findByAccessTokenHash(string $accessTokenHash): ?Order;

    public function existsWithNumber(OrderNumber $number): bool;

    public function existsWithDelivery(int $deliveryId): bool;

    public function save(Order $order): void;
}
