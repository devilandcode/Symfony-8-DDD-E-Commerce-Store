<?php

declare(strict_types=1);

namespace App\Favorite\Domain\Exception;

final class ProductNotInFavoritesException extends \DomainException
{
    public static function withProductId(int $productId): self
    {
        return new self(sprintf('Product with ID %d is not in favorites.', $productId));
    }
}
