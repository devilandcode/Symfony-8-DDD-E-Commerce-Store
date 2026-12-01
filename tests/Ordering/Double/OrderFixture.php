<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use App\Ordering\Domain\ValueObject\OrderNumber;
use App\Ordering\Domain\ValueObject\PickupPoint;

final class OrderFixture
{
    public const string ACCESS_TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa1';

    public static function line(int $productId, int $priceMinorUnits, int $quantity, ?int $oldPriceMinorUnits = null, string $currency = 'USD'): OrderLine
    {
        return new OrderLine(
            $productId,
            'Product '.$productId,
            'product-'.$productId,
            Money::of($priceMinorUnits, $currency),
            $oldPriceMinorUnits,
            $quantity,
        );
    }

    /** @param list<OrderLine>|null $lines */
    public static function order(?array $lines = null, ?AppliedPromo $promo = null, ?int $customerId = null): Order
    {
        return Order::place(
            OrderNumber::fromString('HV-261130-ABC234'),
            hash('sha256', self::ACCESS_TOKEN),
            $customerId,
            new CustomerContact('Jane', 'Doe', '+375 29 123-45-67', 'Jane@Example.com'),
            new PickupPoint(1, 'HV Store', 'Zamkovaya 27'),
            null,
            $lines ?? [self::line(1, 1000, 2, 1500), self::line(2, 550, 1)],
            $promo,
            new \DateTimeImmutable('2026-11-30 12:00:00'),
        );
    }
}
