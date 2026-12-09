<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Application;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Order\AdminUseCases\ChangeOrderStatus\ChangeOrderStatusHandler;
use App\Ordering\Application\Order\AdminUseCases\Input\ChangeOrderStatusDTO;
use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderItemsDTO;
use App\Ordering\Application\Order\AdminUseCases\UpdateOrderItems\UpdateOrderItemsHandler;
use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\EmptyOrderException;
use App\Ordering\Domain\Exception\InvalidOrderStatusTransitionException;
use App\Ordering\Domain\Exception\OrderItemsNotEditableException;
use App\Tests\Ordering\Double\FakeCatalogStock;
use App\Tests\Ordering\Double\ImmediateTransaction;
use App\Tests\Ordering\Double\InMemoryOrderRepository;
use App\Tests\Ordering\Double\OrderFixture;
use PHPUnit\Framework\TestCase;

final class AdminOrderHandlersTest extends TestCase
{
    private ImmediateTransaction $transaction;
    private InMemoryOrderRepository $orders;
    private FakeCatalogStock $stock;

    protected function setUp(): void
    {
        $this->transaction = new ImmediateTransaction();
        $this->orders = new InMemoryOrderRepository();
        // The fixture order holds 2 × product 1 (10.00, was 15.00) and 1 × product 2 (5.50); stock is what is left.
        $this->orders->save(OrderFixture::order());
        $this->stock = (new FakeCatalogStock())
            ->add(1, 1200, 3, oldPriceMinorUnits: 1500)
            ->add(2, 550, 0)
            ->add(3, 450, 4)
            ->add(4, 100, 4, currencyCode: 'BYN');
    }

    public function testCancellingAnOrderReturnsItsItemsToStock(): void
    {
        $this->changeStatus(OrderStatus::CANCELLED);

        self::assertSame(OrderStatus::CANCELLED, $this->orders->orders[1]->getStatus());
        self::assertSame([1 => 5, 2 => 1, 3 => 4, 4 => 4], $this->stock->stock);
        self::assertSame([1], $this->orders->lockedIds);
        self::assertSame(1, $this->transaction->committed);
    }

    public function testConfirmingAnOrderDoesNotMoveStock(): void
    {
        $this->changeStatus(OrderStatus::CONFIRMED);

        self::assertSame(OrderStatus::CONFIRMED, $this->orders->orders[1]->getStatus());
        self::assertSame([1 => 3, 2 => 0, 3 => 4, 4 => 4], $this->stock->stock);
        self::assertSame([], $this->stock->lockCalls);
    }

    public function testAnInvalidTransitionChangesNothing(): void
    {
        try {
            $this->changeStatus(OrderStatus::COMPLETED);
            self::fail('The transition must be rejected.');
        } catch (InvalidOrderStatusTransitionException) {
        }

        self::assertSame(OrderStatus::NEW, $this->orders->orders[1]->getStatus());
        self::assertSame(1, $this->transaction->rolledBack);
    }

    public function testAMissingOrderIsReported(): void
    {
        $this->expectException(OrderNotFoundException::class);

        (new ChangeOrderStatusHandler($this->transaction, $this->orders, $this->stock))(new ChangeOrderStatusDTO(99, OrderStatus::CONFIRMED));
    }

    public function testItemQuantityChangesMoveStockByTheDifference(): void
    {
        $this->updateItems([1 => 4, 2 => 0]);

        $order = $this->orders->orders[1];
        self::assertSame([1 => 4], $order->reservedQuantities());
        self::assertSame(1000, $order->getItems()[0]->getUnitPrice()->getMinorUnits(), 'The existing price snapshot is kept.');
        self::assertSame(4000, $order->getTotal()->getMinorUnits());
        self::assertSame([1 => 1, 2 => 1, 3 => 4, 4 => 4], $this->stock->stock);
        self::assertSame([[1, 2]], $this->stock->lockCalls);
    }

    public function testANewProductIsAddedAtItsCurrentPrice(): void
    {
        $this->updateItems([], addProductId: 3, addQuantity: 2);

        $order = $this->orders->orders[1];
        self::assertSame(2, $order->quantityOf(3));
        self::assertSame(450, $order->getItems()[2]->getUnitPrice()->getMinorUnits());
        self::assertSame(3450, $order->getSubtotal()->getMinorUnits());
        self::assertSame(2, $this->stock->stock[3]);
    }

    public function testAddingMoreThanTheStockIsRejected(): void
    {
        $this->expectException(InsufficientStockException::class);

        $this->updateItems([1 => 6]);
    }

    public function testAddingAnUnknownProductIsRejected(): void
    {
        $this->expectException(ProductUnavailableException::class);

        $this->updateItems([], addProductId: 42);
    }

    public function testItemsOfAnOrderReadyForPickupCannotBeChanged(): void
    {
        $order = $this->orders->orders[1];
        $order->confirm(new \DateTimeImmutable());
        $order->markReadyForPickup(new \DateTimeImmutable());

        try {
            $this->updateItems([1 => 1]);
            self::fail('Items must not be editable.');
        } catch (OrderItemsNotEditableException) {
        }

        self::assertSame(3, $this->stock->stock[1]);
    }

    public function testReplacingTheOnlyLineWithAnotherProductMovesStock(): void
    {
        $order = OrderFixture::order([OrderFixture::line(1, 1000, 2, 1500)]);
        (new \ReflectionProperty(Order::class, 'id'))->setValue($order, 1);
        $this->orders->orders = [1 => $order];

        $this->updateItems([1 => 0], addProductId: 3, addQuantity: 2);

        $updated = $this->orders->orders[1];
        self::assertSame([3 => 2], $updated->reservedQuantities());
        self::assertSame(450, $updated->getItems()[0]->getUnitPrice()->getMinorUnits());
        self::assertSame(5, $this->stock->stock[1]);
        self::assertSame(2, $this->stock->stock[3]);
        self::assertSame(1, $this->transaction->committed);
    }

    public function testRemovingTheOnlyLineWithoutAReplacementIsRejected(): void
    {
        $order = OrderFixture::order([OrderFixture::line(1, 1000, 2, 1500)]);
        (new \ReflectionProperty(Order::class, 'id'))->setValue($order, 1);
        $this->orders->orders = [1 => $order];

        try {
            $this->updateItems([1 => 0]);
            self::fail('An order cannot be emptied.');
        } catch (EmptyOrderException) {
        }

        self::assertSame(2, $this->orders->orders[1]->quantityOf(1));
        self::assertSame(3, $this->stock->stock[1]);
        self::assertSame(1, $this->transaction->rolledBack);
    }

    private function changeStatus(OrderStatus $status): void
    {
        (new ChangeOrderStatusHandler($this->transaction, $this->orders, $this->stock))(new ChangeOrderStatusDTO(1, $status));
    }

    /** @param array<int, int> $quantities */
    private function updateItems(array $quantities, ?int $addProductId = null, int $addQuantity = 1): void
    {
        (new UpdateOrderItemsHandler($this->transaction, $this->orders, $this->stock))(
            new UpdateOrderItemsDTO(1, $quantities, $addProductId, $addQuantity),
        );
    }
}
