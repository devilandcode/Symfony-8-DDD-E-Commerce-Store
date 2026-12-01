<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

use App\Ordering\Domain\Exception\InvalidOrderDataException;

/** Snapshot of the promo code that was valid when the order was placed; later promo changes do not affect it. */
final readonly class AppliedPromo
{
    private function __construct(
        private string $code,
        private string $title,
        private DiscountPercentage $percentage,
    ) {
    }

    public static function create(string $code, string $title, DiscountPercentage $percentage): self
    {
        $code = trim($code);
        if ('' === $code || mb_strlen($code) > 64) {
            throw new InvalidOrderDataException('A promo code must contain 1 to 64 characters.');
        }

        return new self($code, mb_substr(trim($title), 0, 255), $percentage);
    }

    public function discountOf(Money $amount): Money
    {
        return $this->percentage->discountOf($amount);
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getPercentage(): DiscountPercentage
    {
        return $this->percentage;
    }
}
