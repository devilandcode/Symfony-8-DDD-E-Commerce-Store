<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\QuoteCartPromo;

use App\Ordering\Application\Interface\PromoCodeProviderInterface;
use App\Ordering\Application\Order\FrontUseCases\Input\QuoteCartPromoDTO;
use App\Ordering\Application\Order\FrontUseCases\Output\CartPromoQuoteDTO;
use App\Ordering\Domain\ValueObject\Money;

/**
 * Preview of the promo discount for the cart page. It validates the code on the server and applies the same domain
 * rounding rule that the Order aggregate uses when the order is placed (where the promo is validated again).
 */
final readonly class QuoteCartPromoHandler
{
    public function __construct(private PromoCodeProviderInterface $promoCodes)
    {
    }

    public function __invoke(QuoteCartPromoDTO $input): CartPromoQuoteDTO
    {
        $code = trim((string) $input->promoCode);
        if ('' === $code) {
            return new CartPromoQuoteDTO(null, null, null, false, []);
        }

        $promo = $this->promoCodes->findActive($code);
        if (null === $promo) {
            return new CartPromoQuoteDTO(null, null, null, true, []);
        }

        $discounts = [];
        foreach ($input->subtotalsByCurrency as $currencyCode => $subtotal) {
            $discounts[(string) $currencyCode] = $promo->discountOf(Money::of($subtotal, (string) $currencyCode))->getMinorUnits();
        }

        return new CartPromoQuoteDTO(
            $promo->getCode(),
            $promo->getTitle(),
            $promo->getPercentage()->getPercent(),
            false,
            $discounts,
        );
    }
}
