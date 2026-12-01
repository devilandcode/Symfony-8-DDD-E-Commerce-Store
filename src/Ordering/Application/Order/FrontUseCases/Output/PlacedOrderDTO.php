<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Output;

final readonly class PlacedOrderDTO
{
    /** @param string $accessToken secret for the confirmation page; only its digest is stored */
    public function __construct(
        public string $orderNumber,
        public string $accessToken,
    ) {
    }
}
