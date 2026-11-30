<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Exception;

final class ProductNotFoundException extends \RuntimeException
{
    public static function withSlug(string $slug): self
    {
        return new self(sprintf('Product with slug "%s" was not found.', $slug));
    }
}
