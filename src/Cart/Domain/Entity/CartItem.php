<?php

declare(strict_types=1);

namespace App\Cart\Domain\Entity;

use App\Cart\Domain\ValueObject\Quantity;
use App\Cart\Domain\ValueObject\StockLimit;
use App\Catalog\Domain\Entity\Product;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'cart_item')]
#[ORM\UniqueConstraint(name: 'uniq_cart_item_cart_product', columns: ['cart_id', 'product_id'])]
class CartItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint', unique: true)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'cart_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE', foreignKeyName: 'fk_cart_item_cart')]
    private Cart $cart;

    #[ORM\Column(name: 'product_id', type: 'bigint', nullable: false, insertable: false, updatable: false)]
    private int $productId;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE', foreignKeyName: 'fk_cart_item_product')]
    private ?Product $product = null;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $quantity;

    /** @internal Create items through Cart::addProduct() only. */
    public function __construct(Cart $cart, int $productId, Quantity $quantity, StockLimit $stock)
    {
        $stock->ensureAllows($quantity);

        $this->cart = $cart;
        $this->productId = $productId;
        $this->quantity = $quantity->getValue();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getQuantity(): Quantity
    {
        return Quantity::of($this->quantity);
    }

    /** @internal Called by the Cart aggregate root. */
    public function increaseBy(Quantity $addition, StockLimit $stock): void
    {
        $this->changeTo($this->getQuantity()->add($addition), $stock);
    }

    /** @internal Called by the Cart aggregate root. */
    public function changeTo(Quantity $quantity, StockLimit $stock): void
    {
        $stock->ensureAllows($quantity);

        $this->quantity = $quantity->getValue();
    }
}
