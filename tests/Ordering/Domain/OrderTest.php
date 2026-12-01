<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Domain;

use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\EmptyOrderException;
use App\Ordering\Domain\Exception\InvalidOrderDataException;
use App\Ordering\Domain\Exception\InvalidOrderStatusTransitionException;
use App\Ordering\Domain\Exception\MixedCurrencyException;
use App\Ordering\Domain\Exception\OrderItemNotFoundException;
use App\Ordering\Domain\Exception\OrderItemsNotEditableException;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\DiscountPercentage;
use App\Tests\Ordering\Double\OrderFixture;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-11-30 13:00:00');
    }

    public function testPlacingAnOrderSnapshotsLinesAndCalculatesTotals(): void
    {
        $order = OrderFixture::order();

        self::assertSame(OrderStatus::NEW, $order->getStatus());
        self::assertSame('USD', $order->getCurrencyCode());
        self::assertSame(3550, $order->getProductsTotal()->getMinorUnits());
        self::assertSame(1000, $order->getProductDiscount()->getMinorUnits());
        self::assertSame(2550, $order->getSubtotal()->getMinorUnits());
        self::assertSame(0, $order->getPromoDiscount()->getMinorUnits());
        self::assertSame(2550, $order->getTotal()->getMinorUnits());
        self::assertNull($order->getAppliedPromo());

        $item = $order->getItems()[0];
        self::assertSame(1, $item->getProductId());
        self::assertSame('Product 1', $item->getTitle());
        self::assertSame('product-1', $item->getSlug());
        self::assertSame(1000, $item->getUnitPrice()->getMinorUnits());
        self::assertSame(1500, $item->getUnitOldPrice()?->getMinorUnits());
        self::assertSame(2000, $item->getLineTotal()->getMinorUnits());
        self::assertSame('jane@example.com', $order->getContact()->getEmail());
    }

    public function testThePromoPercentageAppliesToTheDiscountedSubtotalRoundedHalfUp(): void
    {
        $order = OrderFixture::order(promo: AppliedPromo::create('AUTUMN', 'Autumn sale', DiscountPercentage::of(15)));

        // 15% of 25.50 is 3.825, rounded half up to 3.83.
        self::assertSame(383, $order->getPromoDiscount()->getMinorUnits());
        self::assertSame(2167, $order->getTotal()->getMinorUnits());
        self::assertSame('AUTUMN', $order->getAppliedPromo()?->getCode());
        self::assertSame(15, $order->getAppliedPromo()?->getPercentage()->getPercent());
    }

    public function testAnOrderCannotMixCurrencies(): void
    {
        $this->expectException(MixedCurrencyException::class);

        OrderFixture::order([OrderFixture::line(1, 1000, 1), OrderFixture::line(2, 1000, 1, currency: 'BYN')]);
    }

    public function testAnOrderNeedsAtLeastOneLine(): void
    {
        $this->expectException(EmptyOrderException::class);

        OrderFixture::order([]);
    }

    public function testTheSameProductCannotAppearTwice(): void
    {
        $this->expectException(InvalidOrderDataException::class);

        OrderFixture::order([OrderFixture::line(1, 1000, 1), OrderFixture::line(1, 1000, 2)]);
    }

    public function testTheHappyPathTransitionsAreAllowed(): void
    {
        $order = OrderFixture::order();

        $order->confirm($this->now);
        self::assertSame(OrderStatus::CONFIRMED, $order->getStatus());
        $order->markReadyForPickup($this->now);
        self::assertSame(OrderStatus::READY_FOR_PICKUP, $order->getStatus());
        $order->complete($this->now);
        self::assertSame(OrderStatus::COMPLETED, $order->getStatus());
        self::assertSame($this->now, $order->getUpdatedAt());
    }

    public function testSkippingAStatusIsRejected(): void
    {
        $order = OrderFixture::order();

        $this->expectException(InvalidOrderStatusTransitionException::class);

        $order->complete($this->now);
    }

    public function testACompletedOrderCannotBeCancelled(): void
    {
        $order = OrderFixture::order();
        $order->changeStatus(OrderStatus::CONFIRMED, $this->now);
        $order->changeStatus(OrderStatus::READY_FOR_PICKUP, $this->now);
        $order->changeStatus(OrderStatus::COMPLETED, $this->now);

        $this->expectException(InvalidOrderStatusTransitionException::class);

        $order->cancel($this->now);
    }

    public function testAnOrderCannotBeMovedBackToNew(): void
    {
        $order = OrderFixture::order();
        $order->confirm($this->now);

        $this->expectException(InvalidOrderStatusTransitionException::class);

        $order->changeStatus(OrderStatus::NEW, $this->now);
    }

    public function testACancelledOrderReservesNoStock(): void
    {
        $order = OrderFixture::order();
        self::assertSame([1 => 2, 2 => 1], $order->reservedQuantities());

        $order->cancel($this->now);

        self::assertSame(OrderStatus::CANCELLED, $order->getStatus());
        self::assertSame([], $order->reservedQuantities());
    }

    public function testAddingAnExistingProductKeepsItsPriceSnapshot(): void
    {
        $order = OrderFixture::order();

        $order->addItem(OrderFixture::line(1, 9999, 1), $this->now);

        self::assertSame(3, $order->quantityOf(1));
        self::assertSame(1000, $order->getItems()[0]->getUnitPrice()->getMinorUnits());
        self::assertSame(3550, $order->getSubtotal()->getMinorUnits());
    }

    public function testAddingANewProductUsesTheGivenCurrentPriceAndRecalculatesThePromo(): void
    {
        $order = OrderFixture::order(promo: AppliedPromo::create('TEN', '', DiscountPercentage::of(10)));

        $order->addItem(OrderFixture::line(3, 450, 1), $this->now);

        self::assertSame(3000, $order->getSubtotal()->getMinorUnits());
        self::assertSame(300, $order->getPromoDiscount()->getMinorUnits());
        self::assertSame(2700, $order->getTotal()->getMinorUnits());
    }

    public function testChangingAndRemovingItemsRecalculatesTotals(): void
    {
        $order = OrderFixture::order();

        $order->changeItemQuantity(2, 3, $this->now);
        self::assertSame(3650, $order->getSubtotal()->getMinorUnits());

        $order->removeItem(1, $this->now);
        self::assertSame(1650, $order->getTotal()->getMinorUnits());
        self::assertSame(0, $order->quantityOf(1));
    }

    public function testTheLastItemCannotBeRemoved(): void
    {
        $order = OrderFixture::order([OrderFixture::line(1, 1000, 1)]);

        $this->expectException(EmptyOrderException::class);

        $order->removeItem(1, $this->now);
    }

    public function testChangingAnUnknownItemIsRejected(): void
    {
        $order = OrderFixture::order();

        $this->expectException(OrderItemNotFoundException::class);

        $order->changeItemQuantity(42, 1, $this->now);
    }

    public function testItemsCannotBeChangedOnceTheOrderIsReadyForPickup(): void
    {
        $order = OrderFixture::order();
        $order->confirm($this->now);
        self::assertTrue($order->canChangeItems());
        $order->markReadyForPickup($this->now);
        self::assertFalse($order->canChangeItems());

        $this->expectException(OrderItemsNotEditableException::class);

        $order->changeItemQuantity(1, 1, $this->now);
    }

    public function testAccessIsGrantedByTheTokenDigestOrTheOwningCustomer(): void
    {
        $order = OrderFixture::order(customerId: 7);

        self::assertTrue($order->isAccessibleWith(hash('sha256', OrderFixture::ACCESS_TOKEN)));
        self::assertFalse($order->isAccessibleWith(hash('sha256', 'other')));
        self::assertTrue($order->isPlacedBy(7));
        self::assertFalse($order->isPlacedBy(8));
        self::assertFalse(OrderFixture::order()->isPlacedBy(7));
    }

    public function testTheCommentIsLimited(): void
    {
        $order = OrderFixture::order();
        $order->updateComment('  Call me first  ', $this->now);
        self::assertSame('Call me first', $order->getComment());

        $this->expectException(InvalidOrderDataException::class);

        $order->updateComment(str_repeat('a', 2001), $this->now);
    }
}
