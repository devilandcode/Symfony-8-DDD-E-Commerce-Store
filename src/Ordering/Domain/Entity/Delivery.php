<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Entity;

use App\Ordering\Domain\Exception\InvalidOrderDataException;
use App\Ordering\Domain\ValueObject\PickupPoint;
use Doctrine\ORM\Mapping as ORM;

/**
 * Delivery option: a free pickup point (name + address). Only active ones can be chosen for new orders,
 * listed by position. Orders keep their own snapshot (PickupPoint), so a referenced point is deactivated, not deleted.
 */
#[ORM\Entity]
#[ORM\Table(name: 'delivery')]
#[ORM\Index(name: 'idx_delivery_active_position', columns: ['is_active', 'position'])]
class Delivery
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: 'string', length: 255, nullable: false)]
    private string $name;

    #[ORM\Column(name: 'address', type: 'string', length: 255, nullable: false)]
    private string $address;

    #[ORM\Column(name: 'is_active', type: 'boolean', nullable: false, options: ['default' => true])]
    private bool $isActive;

    #[ORM\Column(name: 'position', type: 'integer', nullable: false, options: ['default' => 0])]
    private int $position;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $updatedAt;

    private function __construct()
    {
    }

    public static function create(string $name, string $address, int $position, bool $isActive, \DateTimeImmutable $now): self
    {
        $delivery = new self();
        $delivery->rename($name, $address, $position);
        $delivery->isActive = $isActive;
        $delivery->createdAt = $now;
        $delivery->updatedAt = $now;

        return $delivery;
    }

    public function update(string $name, string $address, int $position, \DateTimeImmutable $now): void
    {
        $this->rename($name, $address, $position);
        $this->updatedAt = $now;
    }

    public function activate(\DateTimeImmutable $now): void
    {
        $this->isActive = true;
        $this->updatedAt = $now;
    }

    public function deactivate(\DateTimeImmutable $now): void
    {
        $this->isActive = false;
        $this->updatedAt = $now;
    }

    /** Snapshot for an order. Only an active, persisted pickup point can be chosen. */
    public function toPickupPoint(): PickupPoint
    {
        if (!$this->isActive || null === $this->id) {
            throw new InvalidOrderDataException('The selected pickup point is not available.');
        }

        return new PickupPoint((int) $this->id, $this->name, $this->address);
    }

    public function getId(): ?int
    {
        return null === $this->id ? null : (int) $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function rename(string $name, string $address, int $position): void
    {
        $name = trim($name);
        $address = trim($address);

        if ('' === $name || mb_strlen($name) > 255) {
            throw new InvalidOrderDataException('Pickup point name must contain 1 to 255 characters.');
        }

        if ('' === $address || mb_strlen($address) > 255) {
            throw new InvalidOrderDataException('Pickup point address must contain 1 to 255 characters.');
        }

        $this->name = $name;
        $this->address = $address;
        $this->position = $position;
    }
}
