<?php

declare(strict_types=1);

namespace App\Web\Application\CartPage\Output;

use App\Ordering\Application\Order\FrontUseCases\Output\CartPromoQuoteDTO;

final readonly class CartSummaryView
{
    /** @param list<CartSummaryTotalView> $totals one per currency in the cart */
    public function __construct(
        public array $totals,
        public CartPromoQuoteDTO $promo,
    ) {
    }

    /** Orders are single-currency, so a cart with several currencies cannot be checked out as is. */
    public function hasMixedCurrencies(): bool
    {
        return \count($this->totals) > 1;
    }
}
