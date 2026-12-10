<?php

declare(strict_types=1);

namespace App\Tests\Favorite\Double;

use App\Favorite\Application\FrontUseCases\Output\FavoritableProductDTO;
use App\Favorite\Application\Interface\FavoritableProductProviderInterface;

final readonly class FakeProductProvider implements FavoritableProductProviderInterface
{
    /** @param array<int, FavoritableProductDTO> $products */
    public function __construct(private array $products)
    {
    }

    public function find(int $productId): ?FavoritableProductDTO
    {
        return $this->products[$productId] ?? null;
    }
}
