<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

/**
 * Whole-percent discount (1..100).
 *
 * Rounding rule: the discount is rounded half up to whole minor units, computed with integers only:
 * discount = floor((amount * percent + 50) / 100). Example: 10% of 1005 minor units = 100.5 -> 101.
 */
final readonly class DiscountPercentage
{
    public const int MIN = 1;
    public const int MAX = 100;

    private function __construct(private int $percent)
    {
    }

    public static function of(int $percent): self
    {
        if ($percent < self::MIN || $percent > self::MAX) {
            throw new \InvalidArgumentException(sprintf('A discount percentage must be between %d and %d.', self::MIN, self::MAX));
        }

        return new self($percent);
    }

    public function discountOf(Money $amount): Money
    {
        return Money::of(
            intdiv($amount->getMinorUnits() * $this->percent + 50, 100),
            $amount->getCurrencyCode(),
        );
    }

    public function getPercent(): int
    {
        return $this->percent;
    }
}
