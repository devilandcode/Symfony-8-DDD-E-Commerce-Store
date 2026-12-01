<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\TransactionInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Unlike EntityManager::wrapInTransaction(), a failure does not close the entity manager: the transaction is rolled
 * back and the unit of work is cleared, so in-memory changes of the failed use case can never be flushed later,
 * while the request can still read data, e.g. to re-render a form with the business error.
 */
final readonly class DoctrineTransaction implements TransactionInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function run(callable $operation): mixed
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $result = $operation();
            $this->entityManager->flush();
            $connection->commit();

            return $result;
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $this->entityManager->clear();

            throw $exception;
        }
    }
}
