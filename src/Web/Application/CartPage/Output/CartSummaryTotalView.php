<?php

declare(strict_types=1);

namespace App\Web\Application\CartPage\Output;

/** Cart summary for one currency. Money in integer minor units. */
final readonly class CartSummaryTotalView
{
    public function __construct(
        public string $currencyCode,
        public int $productsMinorUnits,
        public int $discountMinorUnits,
        public int $promoDiscountMinorUnits,
        public int $totalMinorUnits,
    ) {
    }
}
