<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

use App\Ordering\Domain\Enum\OrderStatus;

final class OrderItemsNotEditableException extends OrderingDomainException
{
    public static function inStatus(OrderStatus $status): self
    {
        return new self(sprintf('Items of an order in status "%s" cannot be changed. Only new or confirmed orders can be edited.', $status->label()));
    }
}
