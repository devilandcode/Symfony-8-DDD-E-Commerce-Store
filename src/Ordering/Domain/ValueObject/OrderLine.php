<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

use App\Ordering\Domain\Exception\InvalidOrderDataException;

/**
 * A product to put into an order, with the catalog data captured at that moment (title, slug, price, old price).
 * The old price is kept only when it is above the price, i.e. when it represents a product-level discount.
 */
final readonly class OrderLine
{
    public ?int $unitOldPriceMinorUnits;

    public function __construct(
        public int $productId,
        public string $title,
        public string $slug,
        public Money $unitPrice,
        ?int $unitOldPriceMinorUnits,
        public int $quantity,
    ) {
        if ($productId <= 0) {
            throw new InvalidOrderDataException('Product id must be positive.');
        }

        if ('' === trim($title)) {
            throw new InvalidOrderDataException('Product title is required.');
        }

        if ($quantity < 1) {
            throw new InvalidOrderDataException('Quantity must be at least 1.');
        }

        $this->unitOldPriceMinorUnits = null !== $unitOldPriceMinorUnits && $unitOldPriceMinorUnits > $unitPrice->getMinorUnits()
            ? $unitOldPriceMinorUnits
            : null;
    }
}
