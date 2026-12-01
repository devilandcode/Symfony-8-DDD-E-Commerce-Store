<?php

declare(strict_types=1);

namespace App\Shared\Application;

/** Runs a use case atomically: everything is flushed and committed together, or rolled back on any exception. */
interface TransactionInterface
{
    /**
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function run(callable $operation): mixed;
}
