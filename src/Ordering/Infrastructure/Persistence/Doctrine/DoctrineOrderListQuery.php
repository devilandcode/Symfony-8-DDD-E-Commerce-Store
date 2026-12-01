<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Persistence\Doctrine;

use App\Ordering\Application\Interface\OrderListQueryInterface;
use App\Ordering\Application\Order\AdminUseCases\Output\OrderListItemDTO;
use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Enum\OrderStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/** Scalar read query for the admin order list (no aggregate hydration, no N+1). */
final readonly class DoctrineOrderListQuery implements OrderListQueryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function count(?OrderStatus $status): int
    {
        return (int) $this->filtered($status)
            ->select('COUNT(o.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function find(?OrderStatus $status, int $offset, int $limit): array
    {
        $rows = $this->filtered($status)
            ->select(
                'o.id AS id',
                'o.number AS number',
                'o.status AS status',
                'o.contact.firstName AS firstName',
                'o.contact.lastName AS lastName',
                'o.contact.email AS email',
                'o.contact.phone AS phone',
                'o.pickupPoint.name AS pickupPointName',
                'o.totalMinorUnits AS totalMinorUnits',
                'o.currencyCode AS currencyCode',
                'o.createdAt AS createdAt',
            )
            ->orderBy('o.createdAt', \SortDirection::Descending)
            ->addOrderBy('o.id', \SortDirection::Descending)
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(
            static fn (array $row): OrderListItemDTO => new OrderListItemDTO(
                (int) $row['id'],
                (string) $row['number'],
                $row['status'] instanceof OrderStatus ? $row['status'] : OrderStatus::from((string) $row['status']),
                trim($row['firstName'].' '.$row['lastName']),
                (string) $row['email'],
                (string) $row['phone'],
                (string) $row['pickupPointName'],
                (int) $row['totalMinorUnits'],
                (string) $row['currencyCode'],
                $row['createdAt'],
            ),
            $rows,
        );
    }

    private function filtered(?OrderStatus $status): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()->from(Order::class, 'o');

        if (null !== $status) {
            $query->where('o.status = :status')->setParameter('status', $status);
        }

        return $query;
    }
}
