<?php

declare(strict_types=1);

namespace App\Web\Application\CartPage\Handler;

use App\Cart\Application\FrontUseCases\GetCart\GetCartHandler;
use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Ordering\Application\Delivery\FrontUseCases\ListActivePickupPoints\ListActivePickupPointsHandler;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\CartPage\CartSummaryComposer;
use App\Web\Application\CartPage\Output\ViewCartPageDTO;

final readonly class GetCartPageHandler
{
    public function __construct(
        private FindPageBySlugHandler $findPageBySlug,
        private GetCartHandler $getCart,
        private CartSummaryComposer $composeSummary,
        private ListActivePickupPointsHandler $listPickupPoints,
    ) {
    }

    public function __invoke(?string $appliedPromoCode = null): ViewCartPageDTO
    {
        $cart = ($this->getCart)();

        return new ViewCartPageDTO(
            page: ($this->findPageBySlug)(new Slug('cart')),
            cart: $cart,
            summary: ($this->composeSummary)($cart, $appliedPromoCode),
            pickupPoints: $cart->isEmpty() ? [] : ($this->listPickupPoints)(),
        );
    }
}
