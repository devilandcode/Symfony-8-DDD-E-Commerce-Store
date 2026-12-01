<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Entity;

use App\Ordering\Domain\Exception\InvalidOrderDataException;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use Doctrine\ORM\Mapping as ORM;

/**
 * Order item: internal entity of the Order aggregate, reachable and changeable only through Order.
 * It keeps the product data and price captured when it was added, so later catalog changes never alter it.
 * The product is referenced by id only (no foreign key): the snapshot outlives the catalog product.
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_product')]
#[ORM\UniqueConstraint(name: 'uniq_order_product_order_product', columns: ['order_id', 'product_id'])]
#[ORM\Index(name: 'idx_order_product_product', columns: ['product_id'])]
class OrderProduct
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE', foreignKeyName: 'fk_order_product_order')]
    private Order $order;

    #[ORM\Column(name: 'product_id', type: 'bigint', nullable: false)]
    private int $productId;

    #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: false)]
    private string $title;

    #[ORM\Column(name: 'slug', type: 'string', length: 255, nullable: false)]
    private string $slug;

    #[ORM\Column(name: 'unit_price_minor', type: 'bigint', nullable: false)]
    private int $unitPriceMinorUnits;

    #[ORM\Column(name: 'unit_old_price_minor', type: 'bigint', nullable: true)]
    private ?int $unitOldPriceMinorUnits;

    #[ORM\Column(name: 'currency_code', type: 'string', length: 3, nullable: false)]
    private string $currencyCode;

    #[ORM\Column(name: 'quantity', type: 'integer', nullable: false)]
    private int $quantity;

    #[ORM\Column(name: 'line_total_minor', type: 'bigint', nullable: false)]
    private int $lineTotalMinorUnits;

    /** @internal Created by Order only. */
    public function __construct(Order $order, OrderLine $line)
    {
        $this->order = $order;
        $this->productId = $line->productId;
        $this->title = mb_substr(trim($line->title), 0, 255);
        $this->slug = mb_substr(trim($line->slug), 0, 255);
        $this->unitPriceMinorUnits = $line->unitPrice->getMinorUnits();
        $this->unitOldPriceMinorUnits = $line->unitOldPriceMinorUnits;
        $this->currencyCode = $line->unitPrice->getCurrencyCode();
        $this->setQuantity($line->quantity);
    }

    /** @internal Called by Order only. */
    public function changeQuantity(int $quantity): void
    {
        $this->setQuantity($quantity);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return (int) $this->productId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getUnitPrice(): Money
    {
        return Money::of((int) $this->unitPriceMinorUnits, $this->currencyCode);
    }

    public function getUnitOldPrice(): ?Money
    {
        return null === $this->unitOldPriceMinorUnits ? null : Money::of((int) $this->unitOldPriceMinorUnits, $this->currencyCode);
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /** Price paid for the line: unit price times quantity. */
    public function getLineTotal(): Money
    {
        return Money::of((int) $this->lineTotalMinorUnits, $this->currencyCode);
    }

    /** Line value before the product-level discount: old price (or the price when there is none) times quantity. */
    public function getLineRegularTotal(): Money
    {
        return ($this->getUnitOldPrice() ?? $this->getUnitPrice())->multiply($this->quantity);
    }

    private function setQuantity(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidOrderDataException('Quantity must be at least 1.');
        }

        $this->quantity = $quantity;
        $this->lineTotalMinorUnits = $this->getUnitPrice()->multiply($quantity)->getMinorUnits();
    }
}
