<?php

declare(strict_types=1);

namespace App\Web\Application\ProductSearch\Output;

/** One visible product prepared for the header search dropdown. */
final readonly class ProductSearchHitView
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $categoryTitle,
        public ?string $image,
        public ?string $volume,
        public string $price,
    ) {
    }
}
