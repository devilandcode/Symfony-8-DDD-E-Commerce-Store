<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Input;

final readonly class ListRelatedProductsDTO
{
    public function __construct(
        public int $productId,
        public int $categoryId,
        public ?int $parentCategoryId,
        public int $limit,
    ) {
        if ($limit < 0) {
            throw new \InvalidArgumentException('Related products limit cannot be negative.');
        }
    }
}
