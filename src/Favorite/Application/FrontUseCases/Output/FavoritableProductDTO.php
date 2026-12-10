<?php

declare(strict_types=1);

namespace App\Favorite\Application\FrontUseCases\Output;

final readonly class FavoritableProductDTO
{
    public function __construct(
        public int $id,
        public bool $isVisible,
    ) {
    }

    public function canBeFavorited(): bool
    {
        return $this->isVisible;
    }
}
