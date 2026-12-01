<?php

declare(strict_types=1);

namespace App\Ordering\Application\Delivery\AdminUseCases\Exception;

use App\Ordering\Application\Exception\OrderingApplicationException;

final class DeliveryNotFoundException extends OrderingApplicationException
{
    public static function withId(int $id): self
    {
        return new self(sprintf('Pickup point #%d was not found.', $id));
    }
}
