<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Exception;

final class InsufficientStockException extends \DomainException
{
    public static function forProduct(?int $productId, int $requested, int $available): self
    {
        return new self(sprintf(
            'Product %s has %d unit(s) in stock, %d requested.',
            null === $productId ? '(new)' : '#'.$productId,
            $available,
            $requested,
        ));
    }
}
