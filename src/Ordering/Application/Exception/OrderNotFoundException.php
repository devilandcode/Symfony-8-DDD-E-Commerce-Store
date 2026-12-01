<?php

declare(strict_types=1);

namespace App\Ordering\Application\Exception;

final class OrderNotFoundException extends OrderingApplicationException
{
    public static function create(): self
    {
        return new self('Order not found.');
    }
}
