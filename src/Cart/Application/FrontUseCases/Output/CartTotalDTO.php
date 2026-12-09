<?php

declare(strict_types=1);

namespace App\Cart\Application\FrontUseCases\Output;

final readonly class CartTotalDTO
{
    public function __construct(
        public string $currencyCode,
        public int $productsMinorUnits,
        public int $discountMinorUnits,
        public int $totalMinorUnits,
    ) {
    }
}
