<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage\Output;

/** Slider bounds for the products currently in scope, in stored minor units. */
final readonly class CatalogPriceBounds
{
    public function __construct(
        public int $minimumMinorUnits,
        public int $maximumMinorUnits,
        public string $currencyCode,
        public int $fractionDigits,
        public int $stepMinorUnits,
    ) {
        if ($minimumMinorUnits < 0 || $maximumMinorUnits <= $minimumMinorUnits || $fractionDigits < 0 || $stepMinorUnits < 1) {
            throw new \InvalidArgumentException('Price bounds need a non-empty minor-unit range.');
        }
    }
}
