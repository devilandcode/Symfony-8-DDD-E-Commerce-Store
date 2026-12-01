<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Domain;

use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\MixedCurrencyException;
use App\Ordering\Domain\ValueObject\DiscountPercentage;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyAndPercentageTest extends TestCase
{
    public function testMoneyArithmeticStaysInMinorUnits(): void
    {
        $money = Money::of(1050, 'usd');

        self::assertSame('USD', $money->getCurrencyCode());
        self::assertSame(3150, $money->multiply(3)->getMinorUnits());
        self::assertSame(1100, $money->add(Money::of(50, 'USD'))->getMinorUnits());
        self::assertSame(1000, $money->subtract(Money::of(50, 'USD'))->getMinorUnits());
        self::assertTrue($money->equals(Money::of(1050, 'USD')));
    }

    public function testCurrenciesAreNeverMixed(): void
    {
        $this->expectException(MixedCurrencyException::class);

        Money::of(100, 'USD')->add(Money::of(100, 'BYN'));
    }

    public function testMoneyCannotBeNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::of(100, 'USD')->subtract(Money::of(101, 'USD'));
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function discounts(): iterable
    {
        yield 'exact' => [10, 2550, 255];
        yield 'half rounds up' => [15, 2550, 383];
        yield 'below half rounds down' => [33, 101, 33];
        yield 'one minor unit' => [50, 1, 1];
        yield 'full price' => [100, 2550, 2550];
    }

    #[DataProvider('discounts')]
    public function testPercentageDiscountIsRoundedHalfUpToMinorUnits(int $percent, int $amount, int $expected): void
    {
        self::assertSame($expected, DiscountPercentage::of($percent)->discountOf(Money::of($amount, 'USD'))->getMinorUnits());
    }

    public function testPercentageMustBeBetweenOneAndOneHundred(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DiscountPercentage::of(101);
    }

    public function testOrderNumberFormatIsEnforced(): void
    {
        self::assertSame('HV-261130-ABC234', OrderNumber::fromString('HV-261130-ABC234')->toString());

        $this->expectException(\InvalidArgumentException::class);

        OrderNumber::fromString('hv-1');
    }

    public function testStatusTransitionsMatchTheAgreedLifecycle(): void
    {
        self::assertSame([OrderStatus::CONFIRMED, OrderStatus::CANCELLED], OrderStatus::NEW->allowedTransitions());
        self::assertSame([OrderStatus::READY_FOR_PICKUP, OrderStatus::CANCELLED], OrderStatus::CONFIRMED->allowedTransitions());
        self::assertSame([OrderStatus::COMPLETED, OrderStatus::CANCELLED], OrderStatus::READY_FOR_PICKUP->allowedTransitions());
        self::assertSame([], OrderStatus::COMPLETED->allowedTransitions());
        self::assertSame([], OrderStatus::CANCELLED->allowedTransitions());
        self::assertTrue(OrderStatus::CONFIRMED->allowsItemChanges());
        self::assertFalse(OrderStatus::READY_FOR_PICKUP->allowsItemChanges());
    }
}
