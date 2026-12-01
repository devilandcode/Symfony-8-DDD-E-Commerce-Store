<?php

declare(strict_types=1);

namespace App\Ordering\Application\Output;

use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Enum\OrderStatus;

/** Read model of one order. Money in integer minor units of $currencyCode. */
final readonly class OrderDetailsDTO
{
    /**
     * @param list<OrderItemDTO> $items
     * @param list<OrderStatus>  $allowedTransitions
     */
    public function __construct(
        public int $id,
        public string $number,
        public OrderStatus $status,
        public array $allowedTransitions,
        public bool $canChangeItems,
        public ?int $customerId,
        public string $firstName,
        public string $lastName,
        public string $phone,
        public string $email,
        public int $deliveryId,
        public string $pickupPointName,
        public string $pickupPointAddress,
        public ?string $comment,
        public array $items,
        public string $currencyCode,
        public int $productsTotalMinorUnits,
        public int $productDiscountMinorUnits,
        public int $subtotalMinorUnits,
        public ?string $promoCode,
        public ?string $promoTitle,
        public ?int $promoPercentage,
        public int $promoDiscountMinorUnits,
        public int $totalMinorUnits,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function fromOrder(Order $order): self
    {
        $promo = $order->getAppliedPromo();

        return new self(
            id: $order->getId() ?? throw new \LogicException('Only a persisted order can be viewed.'),
            number: $order->getNumber()->toString(),
            status: $order->getStatus(),
            allowedTransitions: $order->getStatus()->allowedTransitions(),
            canChangeItems: $order->canChangeItems(),
            customerId: $order->getCustomerId(),
            firstName: $order->getContact()->getFirstName(),
            lastName: $order->getContact()->getLastName(),
            phone: $order->getContact()->getPhone(),
            email: $order->getContact()->getEmail(),
            deliveryId: $order->getPickupPoint()->getDeliveryId(),
            pickupPointName: $order->getPickupPoint()->getName(),
            pickupPointAddress: $order->getPickupPoint()->getAddress(),
            comment: $order->getComment(),
            items: array_map(OrderItemDTO::fromItem(...), $order->getItems()),
            currencyCode: $order->getCurrencyCode(),
            productsTotalMinorUnits: $order->getProductsTotal()->getMinorUnits(),
            productDiscountMinorUnits: $order->getProductDiscount()->getMinorUnits(),
            subtotalMinorUnits: $order->getSubtotal()->getMinorUnits(),
            promoCode: $promo?->getCode(),
            promoTitle: $promo?->getTitle(),
            promoPercentage: $promo?->getPercentage()->getPercent(),
            promoDiscountMinorUnits: $order->getPromoDiscount()->getMinorUnits(),
            totalMinorUnits: $order->getTotal()->getMinorUnits(),
            createdAt: $order->getCreatedAt(),
            updatedAt: $order->getUpdatedAt(),
        );
    }
}
