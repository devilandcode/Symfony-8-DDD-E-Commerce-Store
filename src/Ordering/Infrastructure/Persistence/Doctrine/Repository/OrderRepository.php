<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Persistence\Doctrine\Repository;

use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\OrderNumber;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;

final readonly class OrderRepository implements OrderRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findById(int $id): ?Order
    {
        return $this->withItems()
            ->where('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function lockById(int $id): ?Order
    {
        return $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->where('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    public function findByAccessTokenHash(string $accessTokenHash): ?Order
    {
        return $this->withItems()
            ->where('o.accessTokenHash = :hash')
            ->setParameter('hash', $accessTokenHash)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function existsWithNumber(OrderNumber $number): bool
    {
        return null !== $this->entityManager->createQueryBuilder()
            ->select('o.id')
            ->from(Order::class, 'o')
            ->where('o.number = :number')
            ->setParameter('number', $number->toString())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function existsWithDelivery(int $deliveryId): bool
    {
        return null !== $this->entityManager->createQueryBuilder()
            ->select('o.id')
            ->from(Order::class, 'o')
            ->where('o.pickupPoint.deliveryId = :deliveryId')
            ->setParameter('deliveryId', $deliveryId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(Order $order): void
    {
        $this->entityManager->persist($order);
    }

    private function withItems(): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->select('o', 'items')
            ->from(Order::class, 'o')
            ->leftJoin('o.items', 'items')
            ->orderBy('items.id', \SortDirection::Ascending);
    }
}
