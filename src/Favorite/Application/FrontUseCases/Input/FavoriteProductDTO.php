<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\Input;

final readonly class FavoriteProductDTO
{
    public function __construct(
        public int $productId,
    ) {
    }
}
