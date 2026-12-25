<?php

declare(strict_types=1);

namespace App\Tests\Cart\Application;

use App\Cart\Application\FrontUseCases\AddToCart\AddToCartHandler;
use App\Cart\Application\FrontUseCases\Exception\ProductNotFoundException;
use App\Cart\Application\FrontUseCases\Exception\ProductNotPurchasableException;
use App\Cart\Application\FrontUseCases\Input\AddToCartDTO;
use App\Cart\Application\FrontUseCases\Input\RemoveFromCartDTO;
use App\Cart\Application\FrontUseCases\Input\UpdateCartItemQuantityDTO;
use App\Cart\Application\FrontUseCases\Output\PurchasableProductDTO;
use App\Cart\Application\FrontUseCases\RemoveFromCart\RemoveFromCartHandler;
use App\Cart\Application\FrontUseCases\UpdateCartItemQuantity\UpdateCartItemQuantityHandler;
use App\Cart\Domain\Exception\InvalidCartQuantityException;
use App\Cart\Domain\Exception\ProductNotInCartException;
use App\Cart\Domain\ValueObject\CartOwner;
use App\Cart\Domain\ValueObject\Quantity;
use App\Cart\Domain\ValueObject\StockLimit;
use App\Tests\Cart\Double\FakeOwnerProvider;
use App\Tests\Cart\Double\FakeProductProvider;
use App\Tests\Cart\Double\InMemoryCartRepository;
use App\Tests\Ordering\Double\ImmediateTransaction;
use PHPUnit\Framework\TestCase;

final class UpdateAndRemoveCartItemHandlerTest extends TestCase
{
    private InMemoryCartRepository $carts;
    private FakeOwnerProvider $owners;
    private ImmediateTransaction $transaction;
    private AddToCartHandler $add;
    private UpdateCartItemQuantityHandler $update;
    private RemoveFromCartHandler $remove;

    protected function setUp(): void
    {
        $this->carts = new InMemoryCartRepository();
        $this->owners = new FakeOwnerProvider(CartOwner::guest(hash('sha256', 'guest')));
        $purchasable = new FakeProductProvider([
            1 => new PurchasableProductDTO(1, true, 10),
            2 => new PurchasableProductDTO(2, true, 3),
            3 => new PurchasableProductDTO(3, false, 10),
        ]);
        $this->transaction = new ImmediateTransaction();

        $this->add = new AddToCartHandler($this->carts, $this->owners, $purchasable, $this->transaction);
        $this->update = new UpdateCartItemQuantityHandler($this->carts, $this->owners, $purchasable, $this->transaction);
        $this->remove = new RemoveFromCartHandler($this->carts, $this->owners, $this->transaction);

        ($this->add)(new AddToCartDTO(1, 2));
        ($this->add)(new AddToCartDTO(2, 1));
        $this->transaction->committed = 0;
    }

    public function testUpdateSetsTheQuantity(): void
    {
        $summary = ($this->update)(new UpdateCartItemQuantityDTO(1, 7));

        self::assertSame(8, $summary->totalQuantity);
        self::assertSame(7, $this->carts->all()[0]->getItems()[0]->getQuantity()->getValue());
        self::assertSame(1, $this->transaction->committed);
    }

    public function testQuantityUpToTheStockBalanceIsAcceptedAndAboveIsRejected(): void
    {
        ($this->update)(new UpdateCartItemQuantityDTO(1, 10));

        $this->expectException(InvalidCartQuantityException::class);

        ($this->update)(new UpdateCartItemQuantityDTO(1, 11));
    }

    public function testRejectedUpdateIsNotPersisted(): void
    {
        try {
            ($this->update)(new UpdateCartItemQuantityDTO(2, 4));
            self::fail('Expected exception.');
        } catch (InvalidCartQuantityException) {
        }

        self::assertSame(0, $this->transaction->committed);
        self::assertSame(1, $this->carts->all()[0]->getItems()[1]->getQuantity()->getValue());
    }

    public function testUpdateUsesTheLockedStock(): void
    {
        $update = new UpdateCartItemQuantityHandler(
            $this->carts,
            $this->owners,
            new FakeProductProvider(
                [1 => new PurchasableProductDTO(1, true, 10)],
                [1 => new PurchasableProductDTO(1, true, 3)],
            ),
            $this->transaction,
        );

        try {
            $update(new UpdateCartItemQuantityDTO(1, 4));
            self::fail('Expected exception.');
        } catch (InvalidCartQuantityException) {
        }

        self::assertSame(0, $this->transaction->committed);
        self::assertSame(2, $this->carts->all()[0]->getItems()[0]->getQuantity()->getValue());
    }

    public function testUpdateOfAProductNotInTheCartIsRejected(): void
    {
        $this->expectException(ProductNotInCartException::class);

        ($this->update)(new UpdateCartItemQuantityDTO(3, 1));
    }

    public function testUpdateWithoutAnyCartIsRejected(): void
    {
        $this->owners->current = CartOwner::guest(hash('sha256', 'someone else'));

        $this->expectException(ProductNotInCartException::class);

        ($this->update)(new UpdateCartItemQuantityDTO(1, 1));
    }

    public function testUpdateOfAProductRemovedFromCatalogOrDeactivatedIsRejected(): void
    {
        $this->carts->all()[0]->addProduct(3, Quantity::of(1), StockLimit::ofUnits(10), new \DateTimeImmutable());
        $this->carts->all()[0]->addProduct(4, Quantity::of(1), StockLimit::ofUnits(10), new \DateTimeImmutable());

        foreach ([[3, ProductNotPurchasableException::class], [4, ProductNotFoundException::class]] as [$productId, $exception]) {
            try {
                ($this->update)(new UpdateCartItemQuantityDTO($productId, 1));
                self::fail('Expected exception.');
            } catch (\Throwable $thrown) {
                self::assertInstanceOf($exception, $thrown);
            }
        }
    }

    public function testRemoveDropsTheLine(): void
    {
        $summary = ($this->remove)(new RemoveFromCartDTO(1));

        self::assertSame(1, $summary->totalQuantity);
        self::assertCount(1, $this->carts->all()[0]->getItems());
        self::assertSame(2, $this->carts->all()[0]->getItems()[0]->getProductId());
        self::assertSame(1, $this->transaction->committed);
    }

    public function testRemovingTheLastProductEmptiesTheCart(): void
    {
        ($this->remove)(new RemoveFromCartDTO(1));
        $summary = ($this->remove)(new RemoveFromCartDTO(2));

        self::assertSame(0, $summary->totalQuantity);
        self::assertTrue($this->carts->all()[0]->isEmpty());
    }

    public function testRemoveOfAProductNotInTheCartIsRejected(): void
    {
        try {
            ($this->remove)(new RemoveFromCartDTO(3));
            self::fail('Expected exception.');
        } catch (ProductNotInCartException) {
        }

        self::assertSame(0, $this->transaction->committed);
    }

    public function testRemoveWithoutOwnerIsRejected(): void
    {
        $this->owners->current = null;

        $this->expectException(ProductNotInCartException::class);

        ($this->remove)(new RemoveFromCartDTO(1));
    }
}
