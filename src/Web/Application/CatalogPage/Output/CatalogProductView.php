<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage\Output;

final readonly class CatalogProductView
{
    public function __construct(
        public int $id,
        public string $title,
        public string $brandTitle,
        public ?string $image,
        public string $price,
        public ?string $oldPrice,
        public bool $isNew,
        public bool $isHit,
        public string $slug,
    ) {
    }
}
