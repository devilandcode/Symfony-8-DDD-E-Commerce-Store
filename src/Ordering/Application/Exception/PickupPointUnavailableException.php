<?php

declare(strict_types=1);

namespace App\Ordering\Application\Exception;

final class PickupPointUnavailableException extends OrderingApplicationException
{
    public static function create(): self
    {
        return new self('The selected pickup point is not available. Please choose another one.');
    }
}
