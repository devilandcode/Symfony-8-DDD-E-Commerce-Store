<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\Exception;

final class ProductNotFavoritableException extends \RuntimeException
{
    public static function withId(int $id): self
    {
        return new self(sprintf('Product with ID %d cannot be added to favorites.', $id));
    }
}
