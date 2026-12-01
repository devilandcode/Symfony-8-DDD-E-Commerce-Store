<?php

declare(strict_types=1);

namespace App\Ordering\Application\Output;

/** Current catalog data of a product, read under a row lock. Money in integer minor units. */
final readonly class OrderableProductDTO
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public int $priceMinorUnits,
        public ?int $oldPriceMinorUnits,
        public string $currencyCode,
        public int $availableUnits,
        public bool $isActive,
    ) {
    }
}
