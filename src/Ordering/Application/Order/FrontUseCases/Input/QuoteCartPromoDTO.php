<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Input;

final readonly class QuoteCartPromoDTO
{
    /**
     * @param array<string, int> $subtotalsByCurrency cart amount after product discounts, per currency code
     */
    public function __construct(
        public ?string $promoCode,
        public array $subtotalsByCurrency,
    ) {
    }
}
