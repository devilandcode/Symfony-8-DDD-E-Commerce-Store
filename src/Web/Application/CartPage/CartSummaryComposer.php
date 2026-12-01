<?php

declare(strict_types=1);

namespace App\Web\Application\CartPage;

use App\Cart\Application\FrontUseCases\Output\CartDTO;
use App\Ordering\Application\Order\FrontUseCases\Input\QuoteCartPromoDTO;
use App\Ordering\Application\Order\FrontUseCases\QuoteCartPromo\QuoteCartPromoHandler;
use App\Web\Application\CartPage\Output\CartSummaryTotalView;
use App\Web\Application\CartPage\Output\CartSummaryView;

/** Combines the cart totals (Cart context) with the promo discount preview (Ordering context). */
final readonly class CartSummaryComposer
{
    public function __construct(private QuoteCartPromoHandler $quoteCartPromo)
    {
    }

    public function __invoke(CartDTO $cart, ?string $promoCode): CartSummaryView
    {
        $subtotals = [];
        foreach ($cart->totals as $total) {
            $subtotals[$total->currencyCode] = $total->totalMinorUnits;
        }

        $promo = ($this->quoteCartPromo)(new QuoteCartPromoDTO($promoCode, $subtotals));

        $totals = [];
        foreach ($cart->totals as $total) {
            $promoDiscount = $promo->discountFor($total->currencyCode);
            $totals[] = new CartSummaryTotalView(
                $total->currencyCode,
                $total->productsMinorUnits,
                $total->discountMinorUnits,
                $promoDiscount,
                $total->totalMinorUnits - $promoDiscount,
            );
        }

        return new CartSummaryView($totals, $promo);
    }
}
