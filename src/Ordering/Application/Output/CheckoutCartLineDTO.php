<?php

declare(strict_types=1);

namespace App\Ordering\Application\Output;

final readonly class CheckoutCartLineDTO
{
    public function __construct(
        public int $productId,
        public int $quantity,
    ) {
    }
}
