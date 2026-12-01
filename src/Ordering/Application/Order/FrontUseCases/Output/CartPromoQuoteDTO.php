<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Output;

final readonly class CartPromoQuoteDTO
{
    /**
     * @param bool               $rejected               a code was given but it is invalid or inactive
     * @param array<string, int> $promoDiscountByCurrency promo discount in minor units, per currency code
     */
    public function __construct(
        public ?string $code,
        public ?string $title,
        public ?int $percentage,
        public bool $rejected,
        public array $promoDiscountByCurrency,
    ) {
    }

    public function isApplied(): bool
    {
        return null !== $this->code;
    }

    public function discountFor(string $currencyCode): int
    {
        return $this->promoDiscountByCurrency[$currencyCode] ?? 0;
    }
}
