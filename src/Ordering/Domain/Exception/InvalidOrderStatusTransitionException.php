<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

use App\Ordering\Domain\Enum\OrderStatus;

final class InvalidOrderStatusTransitionException extends OrderingDomainException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self(sprintf('An order cannot change from "%s" to "%s".', $from->label(), $to->label()));
    }
}
