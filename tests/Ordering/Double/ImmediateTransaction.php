<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Shared\Application\TransactionInterface;

final class ImmediateTransaction implements TransactionInterface
{
    public int $committed = 0;
    public int $rolledBack = 0;

    public function run(callable $operation): mixed
    {
        try {
            $result = $operation();
        } catch (\Throwable $exception) {
            ++$this->rolledBack;

            throw $exception;
        }

        ++$this->committed;

        return $result;
    }
}
