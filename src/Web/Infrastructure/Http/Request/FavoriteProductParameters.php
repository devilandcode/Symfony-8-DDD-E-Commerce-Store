<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Request;

use App\Favorite\Application\FrontUseCases\Input\FavoriteProductDTO;
use Symfony\Component\Validator\Constraints as Assert;

/** HTTP shape of the add-to-favorites and remove-from-favorites JSON payload. */
final readonly class FavoriteProductParameters
{
    public function __construct(
        #[Assert\Positive]
        public int $productId,
    ) {
    }

    public function toDto(): FavoriteProductDTO
    {
        return new FavoriteProductDTO($this->productId);
    }
}
