<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Persistence\Doctrine\Repository;

use App\Ordering\Domain\Entity\Delivery;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DeliveryRepository implements DeliveryRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findById(int $id): ?Delivery
    {
        return $this->entityManager->find(Delivery::class, $id);
    }

    public function findAllOrdered(): array
    {
        return $this->ordered(false);
    }

    public function findActiveOrdered(): array
    {
        return $this->ordered(true);
    }

    public function save(Delivery $delivery): void
    {
        $this->entityManager->persist($delivery);
    }

    public function remove(Delivery $delivery): void
    {
        $this->entityManager->remove($delivery);
    }

    /** @return list<Delivery> */
    private function ordered(bool $activeOnly): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('delivery')
            ->from(Delivery::class, 'delivery')
            ->orderBy('delivery.position', \SortDirection::Ascending)
            ->addOrderBy('delivery.name', \SortDirection::Ascending)
            ->addOrderBy('delivery.id', \SortDirection::Ascending);

        if ($activeOnly) {
            $query->where('delivery.isActive = true');
        }

        return $query->getQuery()->getResult();
    }
}
