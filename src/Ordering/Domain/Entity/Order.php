<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Entity;

use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\EmptyOrderException;
use App\Ordering\Domain\Exception\InvalidOrderDataException;
use App\Ordering\Domain\Exception\InvalidOrderStatusTransitionException;
use App\Ordering\Domain\Exception\MixedCurrencyException;
use App\Ordering\Domain\Exception\OrderItemNotFoundException;
use App\Ordering\Domain\Exception\OrderItemsNotEditableException;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Ordering\Domain\ValueObject\DiscountPercentage;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use App\Ordering\Domain\ValueObject\OrderNumber;
use App\Ordering\Domain\ValueObject\PickupPoint;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Order aggregate root. Owns its items, status transitions and all totals.
 *
 * Totals (all in the single order currency, integer minor units):
 * - products total  = sum of (old price, or price when there is none) x quantity
 * - product discount = products total - subtotal, where subtotal = sum of price x quantity
 * - promo discount  = promo percentage of the subtotal, rounded half up (see DiscountPercentage)
 * - total           = subtotal - promo discount
 *
 * The customer account (Customer context) is referenced by id only. Stock is not managed here: the application
 * layer reserves and releases stock around the item and status changes of this aggregate.
 *
 * Mapped with Doctrine attributes, consistent with the rest of the project (documented architectural compromise).
 */
#[ORM\Entity]
#[ORM\Table(name: 'customer_order')]
#[ORM\UniqueConstraint(name: 'uniq_customer_order_number', columns: ['number'])]
#[ORM\UniqueConstraint(name: 'uniq_customer_order_access_token', columns: ['access_token_hash'])]
#[ORM\Index(name: 'idx_customer_order_status', columns: ['status'])]
#[ORM\Index(name: 'idx_customer_order_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'idx_customer_order_customer', columns: ['customer_id'])]
#[ORM\Index(name: 'idx_customer_order_delivery', columns: ['delivery_id'])]
class Order
{
    private const int MAX_COMMENT_LENGTH = 2000;
    private const string TOKEN_HASH_PATTERN = '/\A[0-9a-f]{64}\z/';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(name: 'number', type: 'string', length: 32, nullable: false)]
    private string $number;

    /** SHA-256 digest of the secret that grants access to the order confirmation page. */
    #[ORM\Column(name: 'access_token_hash', type: 'string', length: 64, nullable: false)]
    private string $accessTokenHash;

    #[ORM\Column(name: 'customer_id', type: 'bigint', nullable: true)]
    private ?int $customerId;

    #[ORM\Column(name: 'status', type: 'string', length: 32, enumType: OrderStatus::class, nullable: false)]
    private OrderStatus $status;

    #[ORM\Embedded(class: CustomerContact::class, columnPrefix: false)]
    private CustomerContact $contact;

    #[ORM\Embedded(class: PickupPoint::class, columnPrefix: false)]
    private PickupPoint $pickupPoint;

    #[ORM\Column(name: 'comment', type: 'text', nullable: true)]
    private ?string $comment = null;

    /** @var Collection<int, OrderProduct> */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderProduct::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $items;

    #[ORM\Column(name: 'currency_code', type: 'string', length: 3, nullable: false)]
    private string $currencyCode;

    #[ORM\Column(name: 'products_total_minor', type: 'bigint', nullable: false)]
    private int $productsTotalMinorUnits = 0;

    #[ORM\Column(name: 'product_discount_minor', type: 'bigint', nullable: false)]
    private int $productDiscountMinorUnits = 0;

    #[ORM\Column(name: 'promo_discount_minor', type: 'bigint', nullable: false)]
    private int $promoDiscountMinorUnits = 0;

    #[ORM\Column(name: 'total_minor', type: 'bigint', nullable: false)]
    private int $totalMinorUnits = 0;

    #[ORM\Column(name: 'promo_code', type: 'string', length: 64, nullable: true)]
    private ?string $promoCode = null;

    #[ORM\Column(name: 'promo_title', type: 'string', length: 255, nullable: true)]
    private ?string $promoTitle = null;

    #[ORM\Column(name: 'promo_percentage', type: 'smallint', nullable: true)]
    private ?int $promoPercentage = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $updatedAt;

    private function __construct()
    {
        $this->items = new ArrayCollection();
    }

    /**
     * @param list<OrderLine> $lines one line per product, all in the same currency
     *
     * @throws EmptyOrderException|MixedCurrencyException|InvalidOrderDataException
     */
    public static function place(
        OrderNumber $number,
        string $accessTokenHash,
        ?int $customerId,
        CustomerContact $contact,
        PickupPoint $pickupPoint,
        ?string $comment,
        array $lines,
        ?AppliedPromo $promo,
        \DateTimeImmutable $now,
    ): self {
        if ([] === $lines) {
            throw EmptyOrderException::create();
        }

        if (1 !== preg_match(self::TOKEN_HASH_PATTERN, $accessTokenHash)) {
            throw new InvalidOrderDataException('Order access token digest must be a SHA-256 hex string.');
        }

        if (null !== $customerId && $customerId <= 0) {
            throw new InvalidOrderDataException('Customer id must be positive.');
        }

        $order = new self();
        $order->number = $number->toString();
        $order->accessTokenHash = $accessTokenHash;
        $order->customerId = $customerId;
        $order->status = OrderStatus::NEW;
        $order->contact = $contact;
        $order->pickupPoint = $pickupPoint;
        $order->comment = self::normalizeComment($comment);
        $order->currencyCode = $lines[0]->unitPrice->getCurrencyCode();
        $order->createdAt = $now;
        $order->updatedAt = $now;

        if (null !== $promo) {
            $order->promoCode = $promo->getCode();
            $order->promoTitle = $promo->getTitle();
            $order->promoPercentage = $promo->getPercentage()->getPercent();
        }

        foreach ($lines as $line) {
            $order->appendLine($line);
        }

        $order->recalculateTotals();

        return $order;
    }

    public function confirm(\DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::CONFIRMED, $now);
    }

    public function markReadyForPickup(\DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::READY_FOR_PICKUP, $now);
    }

    public function complete(\DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::COMPLETED, $now);
    }

    /** The caller is responsible for returning the reserved stock (see reservedQuantities()). */
    public function cancel(\DateTimeImmutable $now): void
    {
        $this->transitionTo(OrderStatus::CANCELLED, $now);
    }

    /** @throws InvalidOrderStatusTransitionException */
    public function changeStatus(OrderStatus $target, \DateTimeImmutable $now): void
    {
        match ($target) {
            OrderStatus::CONFIRMED => $this->confirm($now),
            OrderStatus::READY_FOR_PICKUP => $this->markReadyForPickup($now),
            OrderStatus::COMPLETED => $this->complete($now),
            OrderStatus::CANCELLED => $this->cancel($now),
            OrderStatus::NEW => throw InvalidOrderStatusTransitionException::between($this->status, $target),
        };
    }

    public function updateCustomerContact(CustomerContact $contact, \DateTimeImmutable $now): void
    {
        $this->contact = $contact;
        $this->updatedAt = $now;
    }

    public function changePickupPoint(PickupPoint $pickupPoint, \DateTimeImmutable $now): void
    {
        $this->pickupPoint = $pickupPoint;
        $this->updatedAt = $now;
    }

    public function updateComment(?string $comment, \DateTimeImmutable $now): void
    {
        $this->comment = self::normalizeComment($comment);
        $this->updatedAt = $now;
    }

    /**
     * Adds a product at the given (current) price. When the product is already in the order, only its quantity grows
     * and the existing price snapshot is kept.
     */
    public function addItem(OrderLine $line, \DateTimeImmutable $now): void
    {
        $this->assertItemsEditable();

        $existing = $this->findItem($line->productId);
        if (null !== $existing) {
            $existing->changeQuantity($existing->getQuantity() + $line->quantity);
        } else {
            $this->appendLine($line);
        }

        $this->recalculateTotals();
        $this->updatedAt = $now;
    }

    public function changeItemQuantity(int $productId, int $quantity, \DateTimeImmutable $now): void
    {
        $this->assertItemsEditable();

        $item = $this->findItem($productId) ?? throw OrderItemNotFoundException::withProductId($productId);
        $item->changeQuantity($quantity);

        $this->recalculateTotals();
        $this->updatedAt = $now;
    }

    public function removeItem(int $productId, \DateTimeImmutable $now): void
    {
        $this->assertItemsEditable();

        $item = $this->findItem($productId) ?? throw OrderItemNotFoundException::withProductId($productId);
        if (1 === $this->items->count()) {
            throw EmptyOrderException::create();
        }

        $this->items->removeElement($item);

        $this->recalculateTotals();
        $this->updatedAt = $now;
    }

    public function canChangeItems(): bool
    {
        return $this->status->allowsItemChanges();
    }

    public function quantityOf(int $productId): int
    {
        return $this->findItem($productId)?->getQuantity() ?? 0;
    }

    /**
     * Units this order holds out of stock, per product id. A cancelled order holds nothing.
     *
     * @return array<int, int>
     */
    public function reservedQuantities(): array
    {
        if (OrderStatus::CANCELLED === $this->status) {
            return [];
        }

        $quantities = [];
        foreach ($this->items as $item) {
            $quantities[$item->getProductId()] = $item->getQuantity();
        }

        return $quantities;
    }

    public function isAccessibleWith(string $accessTokenHash): bool
    {
        return hash_equals($this->accessTokenHash, $accessTokenHash);
    }

    public function isPlacedBy(int $customerId): bool
    {
        return null !== $this->customerId && (int) $this->customerId === $customerId;
    }

    public function getId(): ?int
    {
        return null === $this->id ? null : (int) $this->id;
    }

    public function getNumber(): OrderNumber
    {
        return OrderNumber::fromString($this->number);
    }

    public function getCustomerId(): ?int
    {
        return null === $this->customerId ? null : (int) $this->customerId;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function getContact(): CustomerContact
    {
        return $this->contact;
    }

    public function getPickupPoint(): PickupPoint
    {
        return $this->pickupPoint;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    /** @return list<OrderProduct> */
    public function getItems(): array
    {
        return array_values($this->items->toArray());
    }

    public function getCurrencyCode(): string
    {
        return $this->currencyCode;
    }

    public function getProductsTotal(): Money
    {
        return Money::of((int) $this->productsTotalMinorUnits, $this->currencyCode);
    }

    public function getProductDiscount(): Money
    {
        return Money::of((int) $this->productDiscountMinorUnits, $this->currencyCode);
    }

    public function getSubtotal(): Money
    {
        return $this->getProductsTotal()->subtract($this->getProductDiscount());
    }

    public function getPromoDiscount(): Money
    {
        return Money::of((int) $this->promoDiscountMinorUnits, $this->currencyCode);
    }

    public function getTotal(): Money
    {
        return Money::of((int) $this->totalMinorUnits, $this->currencyCode);
    }

    public function getAppliedPromo(): ?AppliedPromo
    {
        if (null === $this->promoCode || null === $this->promoPercentage) {
            return null;
        }

        return AppliedPromo::create($this->promoCode, (string) $this->promoTitle, DiscountPercentage::of($this->promoPercentage));
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function transitionTo(OrderStatus $target, \DateTimeImmutable $now): void
    {
        if (!$this->status->canTransitionTo($target)) {
            throw InvalidOrderStatusTransitionException::between($this->status, $target);
        }

        $this->status = $target;
        $this->updatedAt = $now;
    }

    private function appendLine(OrderLine $line): void
    {
        if (!$line->unitPrice->hasCurrency($this->currencyCode)) {
            throw MixedCurrencyException::create();
        }

        if (null !== $this->findItem($line->productId)) {
            throw new InvalidOrderDataException(sprintf('Product #%d appears more than once.', $line->productId));
        }

        $this->items->add(new OrderProduct($this, $line));
    }

    private function recalculateTotals(): void
    {
        $productsTotal = Money::zero($this->currencyCode);
        $subtotal = Money::zero($this->currencyCode);
        foreach ($this->items as $item) {
            $productsTotal = $productsTotal->add($item->getLineRegularTotal());
            $subtotal = $subtotal->add($item->getLineTotal());
        }

        $promoDiscount = $this->getAppliedPromo()?->discountOf($subtotal) ?? Money::zero($this->currencyCode);

        $this->productsTotalMinorUnits = $productsTotal->getMinorUnits();
        $this->productDiscountMinorUnits = $productsTotal->subtract($subtotal)->getMinorUnits();
        $this->promoDiscountMinorUnits = $promoDiscount->getMinorUnits();
        $this->totalMinorUnits = $subtotal->subtract($promoDiscount)->getMinorUnits();
    }

    private function assertItemsEditable(): void
    {
        if (!$this->status->allowsItemChanges()) {
            throw OrderItemsNotEditableException::inStatus($this->status);
        }
    }

    private function findItem(int $productId): ?OrderProduct
    {
        foreach ($this->items as $item) {
            if ($item->getProductId() === $productId) {
                return $item;
            }
        }

        return null;
    }

    private static function normalizeComment(?string $comment): ?string
    {
        $comment = null === $comment ? '' : trim($comment);
        if ('' === $comment) {
            return null;
        }

        if (mb_strlen($comment) > self::MAX_COMMENT_LENGTH) {
            throw new InvalidOrderDataException(sprintf('Comment cannot exceed %d characters.', self::MAX_COMMENT_LENGTH));
        }

        return $comment;
    }
}
