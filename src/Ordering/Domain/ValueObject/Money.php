<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

use App\Ordering\Domain\Exception\MixedCurrencyException;

/** Non-negative amount in integer minor units of an ISO 4217 currency. Currencies are never mixed or converted. */
final readonly class Money
{
    private function __construct(
        private int $minorUnits,
        private string $currencyCode,
    ) {
    }

    public static function of(int $minorUnits, string $currencyCode): self
    {
        $currencyCode = strtoupper(trim($currencyCode));

        if ($minorUnits < 0) {
            throw new \InvalidArgumentException('A money amount cannot be negative.');
        }

        if (1 !== preg_match('/\A[A-Z]{3}\z/', $currencyCode)) {
            throw new \InvalidArgumentException('Currency code must contain three ASCII letters.');
        }

        return new self($minorUnits, $currencyCode);
    }

    public static function zero(string $currencyCode): self
    {
        return self::of(0, $currencyCode);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minorUnits + $other->minorUnits, $this->currencyCode);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::of($this->minorUnits - $other->minorUnits, $this->currencyCode);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw new \InvalidArgumentException('A money amount cannot be multiplied by a negative factor.');
        }

        return new self($this->minorUnits * $factor, $this->currencyCode);
    }

    public function hasCurrency(string $currencyCode): bool
    {
        return $this->currencyCode === strtoupper(trim($currencyCode));
    }

    public function getMinorUnits(): int
    {
        return $this->minorUnits;
    }

    public function getCurrencyCode(): string
    {
        return $this->currencyCode;
    }

    public function equals(self $other): bool
    {
        return $this->minorUnits === $other->minorUnits && $this->currencyCode === $other->currencyCode;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currencyCode !== $other->currencyCode) {
            throw MixedCurrencyException::create();
        }
    }
}
