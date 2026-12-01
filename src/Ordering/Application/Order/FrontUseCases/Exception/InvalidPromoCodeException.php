<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Exception;

use App\Ordering\Application\Exception\OrderingApplicationException;

final class InvalidPromoCodeException extends OrderingApplicationException
{
    public static function create(): self
    {
        return new self('The promo code is invalid or no longer active.');
    }
}
