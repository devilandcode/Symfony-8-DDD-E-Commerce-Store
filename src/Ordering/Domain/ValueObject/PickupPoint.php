<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

use App\Ordering\Domain\Exception\InvalidOrderDataException;
use Doctrine\ORM\Mapping as ORM;

/**
 * Snapshot of the pickup point (Delivery) chosen for an order: its id plus the name and address at that time,
 * so renaming or deactivating the pickup point later does not rewrite order history.
 */
#[ORM\Embeddable]
final readonly class PickupPoint
{
    #[ORM\Column(name: 'delivery_id', type: 'bigint', nullable: false)]
    private int $deliveryId;

    #[ORM\Column(name: 'pickup_point_name', type: 'string', length: 255, nullable: false)]
    private string $name;

    #[ORM\Column(name: 'pickup_point_address', type: 'string', length: 255, nullable: false)]
    private string $address;

    public function __construct(int $deliveryId, string $name, string $address)
    {
        if ($deliveryId <= 0) {
            throw new InvalidOrderDataException('Pickup point id must be positive.');
        }

        $name = trim($name);
        $address = trim($address);
        if ('' === $name || '' === $address) {
            throw new InvalidOrderDataException('Pickup point name and address are required.');
        }

        $this->deliveryId = $deliveryId;
        $this->name = $name;
        $this->address = $address;
    }

    public function getDeliveryId(): int
    {
        return (int) $this->deliveryId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAddress(): string
    {
        return $this->address;
    }
}
