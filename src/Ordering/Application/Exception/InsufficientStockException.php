<?php

declare(strict_types=1);

namespace App\Ordering\Application\Exception;

final class InsufficientStockException extends OrderingApplicationException
{
    public static function forProduct(string $title, int $requested, int $available): self
    {
        return new self(sprintf(
            'Only %d unit(s) of "%s" are in stock, %d requested. Please reduce the quantity.',
            $available,
            $title,
            $requested,
        ));
    }
}
