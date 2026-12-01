<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

final class OrderItemNotFoundException extends OrderingDomainException
{
    public static function withProductId(int $productId): self
    {
        return new self(sprintf('Product #%d is not part of this order.', $productId));
    }
}
