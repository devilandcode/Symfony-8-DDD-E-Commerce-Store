<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

/** Human-friendly unique order reference, e.g. HV-261130-7KQ4M2 (prefix, placement date, random suffix). */
final readonly class OrderNumber implements \Stringable
{
    private const string PATTERN = '/\A[A-Z]{2}-\d{6}-[A-Z0-9]{6}\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = strtoupper(trim($value));

        if (1 !== preg_match(self::PATTERN, $value)) {
            throw new \InvalidArgumentException('Order number has an invalid format.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
