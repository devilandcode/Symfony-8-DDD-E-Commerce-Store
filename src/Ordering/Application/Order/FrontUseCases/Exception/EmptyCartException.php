<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Exception;

use App\Ordering\Application\Exception\OrderingApplicationException;

final class EmptyCartException extends OrderingApplicationException
{
    public static function create(): self
    {
        return new self('Your cart is empty.');
    }
}
