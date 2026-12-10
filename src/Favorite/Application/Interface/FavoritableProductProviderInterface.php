<?php

declare(strict_types=1);

namespace App\Favorite\Application\Interface;

use App\Favorite\Application\FrontUseCases\Output\FavoritableProductDTO;

/** Anti-corruption port: what favorites need to know to decide whether a product can be saved. */
interface FavoritableProductProviderInterface
{
    public function find(int $productId): ?FavoritableProductDTO;
}
