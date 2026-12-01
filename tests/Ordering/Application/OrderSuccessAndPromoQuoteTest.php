<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Application;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Order\FrontUseCases\GetOrderSuccess\GetOrderSuccessHandler;
use App\Ordering\Application\Order\FrontUseCases\Input\GetOrderSuccessDTO;
use App\Ordering\Application\Order\FrontUseCases\Input\QuoteCartPromoDTO;
use App\Ordering\Application\Order\FrontUseCases\QuoteCartPromo\QuoteCartPromoHandler;
use App\Tests\Ordering\Double\FakePromoCodeProvider;
use App\Tests\Ordering\Double\InMemoryOrderRepository;
use App\Tests\Ordering\Double\OrderFixture;
use PHPUnit\Framework\TestCase;

final class OrderSuccessAndPromoQuoteTest extends TestCase
{
    private const string OTHER_TOKEN = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb2';

    private GetOrderSuccessHandler $getOrderSuccess;

    protected function setUp(): void
    {
        $orders = new InMemoryOrderRepository();
        $orders->save(OrderFixture::order(customerId: 7));
        $this->getOrderSuccess = new GetOrderSuccessHandler($orders);
    }

    public function testTheSessionThatPlacedTheOrderSeesIt(): void
    {
        $order = ($this->getOrderSuccess)(new GetOrderSuccessDTO(OrderFixture::ACCESS_TOKEN, [self::OTHER_TOKEN, OrderFixture::ACCESS_TOKEN], null));

        self::assertSame('HV-261130-ABC234', $order->number);
        self::assertSame(2550, $order->totalMinorUnits);
    }

    public function testTheOwningCustomerSeesItFromAnotherSession(): void
    {
        $order = ($this->getOrderSuccess)(new GetOrderSuccessDTO(OrderFixture::ACCESS_TOKEN, [], 7));

        self::assertSame('HV-261130-ABC234', $order->number);
    }

    public function testKnowingTheTokenAloneIsNotEnough(): void
    {
        $this->expectException(OrderNotFoundException::class);

        ($this->getOrderSuccess)(new GetOrderSuccessDTO(OrderFixture::ACCESS_TOKEN, [], 8));
    }

    public function testAnUnknownTokenIsNotFoundEvenWhenRememberedInTheSession(): void
    {
        $this->expectException(OrderNotFoundException::class);

        ($this->getOrderSuccess)(new GetOrderSuccessDTO(self::OTHER_TOKEN, [self::OTHER_TOKEN], 7));
    }

    public function testAMalformedTokenIsNotFound(): void
    {
        $this->expectException(OrderNotFoundException::class);

        ($this->getOrderSuccess)(new GetOrderSuccessDTO('../etc', ['../etc'], null));
    }

    public function testAValidPromoIsQuotedPerCurrency(): void
    {
        $quote = (new QuoteCartPromoHandler((new FakePromoCodeProvider())->add('Autumn', 15, 'Autumn sale')))(
            new QuoteCartPromoDTO(' autumn ', ['USD' => 2550, 'BYN' => 1000]),
        );

        self::assertTrue($quote->isApplied());
        self::assertFalse($quote->rejected);
        self::assertSame('Autumn', $quote->code);
        self::assertSame(15, $quote->percentage);
        self::assertSame(383, $quote->discountFor('USD'));
        self::assertSame(150, $quote->discountFor('BYN'));
    }

    public function testAnUnknownPromoIsRejectedAndAnEmptyCodeIsIgnored(): void
    {
        $handler = new QuoteCartPromoHandler(new FakePromoCodeProvider());

        $rejected = $handler(new QuoteCartPromoDTO('NOPE', ['USD' => 2550]));
        self::assertTrue($rejected->rejected);
        self::assertFalse($rejected->isApplied());
        self::assertSame(0, $rejected->discountFor('USD'));

        $empty = $handler(new QuoteCartPromoDTO('  ', ['USD' => 2550]));
        self::assertFalse($empty->rejected);
        self::assertFalse($empty->isApplied());
    }
}
