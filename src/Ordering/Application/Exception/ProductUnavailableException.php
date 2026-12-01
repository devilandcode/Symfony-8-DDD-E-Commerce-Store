<?php

declare(strict_types=1);

namespace App\Ordering\Application\Exception;

final class ProductUnavailableException extends OrderingApplicationException
{
    public static function withId(int $productId): self
    {
        return new self(sprintf('Product #%d is no longer available.', $productId));
    }

    public static function withTitle(string $title): self
    {
        return new self(sprintf('"%s" is no longer available. Please remove it from the cart.', $title));
    }
}
