<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Application;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Order\FrontUseCases\Exception\EmptyCartException;
use App\Ordering\Application\Order\FrontUseCases\Exception\InvalidPromoCodeException;
use App\Ordering\Application\Order\FrontUseCases\Exception\PersonalDataConsentRequiredException;
use App\Ordering\Application\Order\FrontUseCases\Input\PlaceOrderDTO;
use App\Ordering\Application\Order\FrontUseCases\PlaceOrder\PlaceOrderHandler;
use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\MixedCurrencyException;
use App\Tests\Ordering\Double\FakeCatalogStock;
use App\Tests\Ordering\Double\FakeCheckoutCart;
use App\Tests\Ordering\Double\FakePromoCodeProvider;
use App\Tests\Ordering\Double\ImmediateTransaction;
use App\Tests\Ordering\Double\InMemoryDeliveryRepository;
use App\Tests\Ordering\Double\InMemoryOrderRepository;
use App\Tests\Ordering\Double\RecordingOrderPlacedNotifier;
use App\Tests\Ordering\Double\SequentialOrderReferenceGenerator;
use PHPUnit\Framework\TestCase;

final class PlaceOrderHandlerTest extends TestCase
{
    private ImmediateTransaction $transaction;
    private FakeCheckoutCart $cart;
    private FakeCatalogStock $stock;
    private InMemoryDeliveryRepository $deliveries;
    private InMemoryOrderRepository $orders;
    private FakePromoCodeProvider $promoCodes;
    private RecordingOrderPlacedNotifier $notifications;
    private PlaceOrderHandler $handler;

    protected function setUp(): void
    {
        $this->transaction = new ImmediateTransaction();
        $this->cart = new FakeCheckoutCart([1 => 2, 2 => 1]);
        $this->stock = (new FakeCatalogStock())
            ->add(1, 1000, 5, oldPriceMinorUnits: 1500)
            ->add(2, 550, 1);
        $this->deliveries = new InMemoryDeliveryRepository();
        $this->deliveries->add(1, 'HV Store', 'Zamkovaya 27');
        $this->deliveries->add(2, 'Closed', 'Nowhere', isActive: false);
        $this->orders = new InMemoryOrderRepository();
        $this->promoCodes = (new FakePromoCodeProvider())->add('TEN', 10, 'Ten percent');
        $this->notifications = new RecordingOrderPlacedNotifier();

        $this->handler = new PlaceOrderHandler(
            $this->transaction,
            $this->cart,
            $this->stock,
            $this->deliveries,
            $this->orders,
            $this->promoCodes,
            new SequentialOrderReferenceGenerator(),
            $this->notifications,
        );
    }

    public function testTheCartBecomesAnOrderWithStockWithdrawnAndTheCartCleared(): void
    {
        $placed = ($this->handler)($this->input(promoCode: ' ten ', customerId: 7));

        self::assertCount(1, $this->orders->orders);
        $order = $this->orders->orders[1];
        self::assertSame($placed->orderNumber, $order->getNumber()->toString());
        self::assertTrue($order->isAccessibleWith(hash('sha256', $placed->accessToken)));
        self::assertSame(OrderStatus::NEW, $order->getStatus());
        self::assertSame(7, $order->getCustomerId());
        self::assertSame('HV Store', $order->getPickupPoint()->getName());
        self::assertSame([1 => 2, 2 => 1], $order->reservedQuantities());
        self::assertSame(2550, $order->getSubtotal()->getMinorUnits());
        self::assertSame('TEN', $order->getAppliedPromo()?->getCode());
        self::assertSame(255, $order->getPromoDiscount()->getMinorUnits());
        self::assertSame(2295, $order->getTotal()->getMinorUnits());

        self::assertSame([1 => 3, 2 => 0], $this->stock->stock);
        self::assertSame([[1, 2]], $this->stock->lockCalls);
        self::assertTrue($this->cart->cleared);
        self::assertSame(1, $this->transaction->committed);
        self::assertCount(1, $this->notifications->notifications);
        self::assertSame($placed->orderNumber, $this->notifications->notifications[0]['orderNumber']);
        self::assertSame('Call me', $this->notifications->notifications[0]['comment']);
    }

    public function testNotificationUsesTheContactAndCommentStoredOnTheOrder(): void
    {
        $placed = ($this->handler)(new PlaceOrderDTO(
            '  Jane  ',
            '  Doe  ',
            '  +375 29 123-45-67  ',
            '  Jane@Example.com  ',
            1,
            '   ',
            null,
            true,
            null,
        ));

        self::assertSame(1, $this->transaction->committed);
        self::assertCount(1, $this->notifications->notifications);
        $notification = $this->notifications->notifications[0];
        self::assertSame($placed->orderNumber, $notification['orderNumber']);
        self::assertSame('Jane', $notification['contact']->getFirstName());
        self::assertSame('Doe', $notification['contact']->getLastName());
        self::assertSame('jane@example.com', $notification['contact']->getEmail());
        self::assertSame('+375 29 123-45-67', $notification['contact']->getPhone());
        self::assertNull($notification['comment']);
        self::assertNull($this->orders->orders[1]->getComment());
    }

    public function testPricesAreReadFromTheCatalogUnderTheLock(): void
    {
        $this->stock->changePrice(1, 1200);

        ($this->handler)($this->input());

        self::assertSame(1200, $this->orders->orders[1]->getItems()[0]->getUnitPrice()->getMinorUnits());
    }

    public function testATakenOrderNumberIsRegenerated(): void
    {
        $this->orders->takenNumbers[] = 'HV-'.(new \DateTimeImmutable())->format('ymd').'-000001';

        $placed = ($this->handler)($this->input());

        self::assertStringEndsWith('-000002', $placed->orderNumber);
    }

    public function testInsufficientStockRejectsTheWholeOrder(): void
    {
        $this->cart->quantities = [1 => 2, 2 => 2];

        $this->assertNothingPlaced(InsufficientStockException::class, $this->input());
    }

    public function testAnInvalidPromoCodeRejectsTheOrder(): void
    {
        $this->assertNothingPlaced(InvalidPromoCodeException::class, $this->input(promoCode: 'NOPE'));
    }

    public function testAnInactivePickupPointRejectsTheOrder(): void
    {
        $this->assertNothingPlaced(PickupPointUnavailableException::class, $this->input(deliveryId: 2));
    }

    public function testAnUnknownPickupPointRejectsTheOrder(): void
    {
        $this->assertNothingPlaced(PickupPointUnavailableException::class, $this->input(deliveryId: 99));
    }

    public function testAnInactiveProductRejectsTheOrder(): void
    {
        $this->stock->add(3, 100, 10, isActive: false);
        $this->cart->quantities = [1 => 1, 3 => 1];

        $this->assertNothingPlaced(ProductUnavailableException::class, $this->input());
    }

    public function testACartWithSeveralCurrenciesCannotBeOrdered(): void
    {
        $this->stock->add(3, 100, 10, currencyCode: 'BYN');
        $this->cart->quantities = [1 => 1, 3 => 1];

        $this->assertNothingPlaced(MixedCurrencyException::class, $this->input());
    }

    public function testAnEmptyCartCannotBeOrdered(): void
    {
        $this->cart->quantities = [];

        $this->expectException(EmptyCartException::class);

        try {
            ($this->handler)($this->input());
        } finally {
            self::assertSame([], $this->notifications->notifications);
        }
    }

    public function testPersonalDataConsentIsRequired(): void
    {
        $this->expectException(PersonalDataConsentRequiredException::class);

        try {
            ($this->handler)($this->input(consent: false));
        } finally {
            self::assertSame([], $this->orders->orders);
            self::assertSame(0, $this->transaction->committed);
            self::assertSame([], $this->notifications->notifications);
        }
    }

    /** @param class-string<\Throwable> $exception */
    private function assertNothingPlaced(string $exception, PlaceOrderDTO $input): void
    {
        $stockBefore = $this->stock->stock;

        try {
            ($this->handler)($input);
            self::fail(sprintf('%s was expected.', $exception));
        } catch (\Throwable $thrown) {
            self::assertInstanceOf($exception, $thrown);
        }

        self::assertSame([], $this->orders->orders);
        self::assertSame($stockBefore, $this->stock->stock);
        self::assertFalse($this->cart->cleared);
        self::assertSame(0, $this->transaction->committed);
        self::assertSame(1, $this->transaction->rolledBack);
        self::assertSame([], $this->notifications->notifications);
    }

    private function input(int $deliveryId = 1, ?string $promoCode = null, bool $consent = true, ?int $customerId = null): PlaceOrderDTO
    {
        return new PlaceOrderDTO('Jane', 'Doe', '+375 29 123-45-67', 'jane@example.com', $deliveryId, 'Call me', $promoCode, $consent, $customerId);
    }
}
