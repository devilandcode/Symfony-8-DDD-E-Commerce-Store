<?php

declare(strict_types=1);

namespace App\Catalog\Domain\ValueObject;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final readonly class Balance
{
    #[ORM\Column(name: 'balance', type: 'integer', nullable: false, options: ['default' => 0])]
    private int $units;

    public function __construct(int $units)
    {
        if ($units < 0) {
            throw new \InvalidArgumentException('Product balance cannot be negative.');
        }

        $this->units = $units;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function covers(int $units): bool
    {
        return $this->units >= $units;
    }

    public function withdraw(int $units): self
    {
        return new self($this->units - self::positive($units));
    }

    public function deposit(int $units): self
    {
        return new self($this->units + self::positive($units));
    }

    private static function positive(int $units): int
    {
        if ($units <= 0) {
            throw new \InvalidArgumentException('A stock change must be a positive number of units.');
        }

        return $units;
    }
}
