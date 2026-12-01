<?php

declare(strict_types=1);

namespace App\Web\Application\CartPage\Output;

use App\Cart\Application\FrontUseCases\Output\CartDTO;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use App\Ordering\Application\Delivery\FrontUseCases\Output\PickupPointViewDTO;

final readonly class ViewCartPageDTO
{
    /** @param list<PickupPointViewDTO> $pickupPoints active pickup points, in display order */
    public function __construct(
        public ViewPageDTO $page,
        public CartDTO $cart,
        public CartSummaryView $summary,
        public array $pickupPoints = [],
    ) {
    }
}
