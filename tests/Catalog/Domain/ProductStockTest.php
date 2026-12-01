<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Domain;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Exception\InsufficientStockException;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use PHPUnit\Framework\TestCase;

final class ProductStockTest extends TestCase
{
    public function testStockIsWithdrawnAndReturned(): void
    {
        $product = $this->product(5);

        $product->decreaseStock(5, new \DateTime());
        self::assertSame(0, $product->getBalance()->getUnits());

        $product->increaseStock(2, new \DateTime());
        self::assertSame(2, $product->getBalance()->getUnits());
    }

    public function testMoreUnitsThanInStockCannotBeWithdrawn(): void
    {
        $product = $this->product(3);

        try {
            $product->decreaseStock(4, new \DateTime());
            self::fail('Insufficient stock must be rejected.');
        } catch (InsufficientStockException) {
            self::assertSame(3, $product->getBalance()->getUnits());
        }
    }

    public function testBalanceMovementsRequirePositiveUnits(): void
    {
        $balance = new Balance(3);

        self::assertTrue($balance->covers(3));
        self::assertFalse($balance->covers(4));
        self::assertSame(1, $balance->withdraw(2)->getUnits());
        self::assertSame(5, $balance->deposit(2)->getUnits());
        self::assertSame(3, $balance->getUnits());

        $this->expectException(\InvalidArgumentException::class);

        $balance->withdraw(0);
    }

    private function product(int $units): Product
    {
        $now = new \DateTime();

        return Product::create(
            'Camera',
            new Slug('camera'),
            null,
            null,
            new Price(1000, 'USD'),
            null,
            new Balance($units),
            Category::create('Cameras', new Slug('cameras'), null, null, 0, null, null, null, null, 0, true, $now),
            Brand::create('Acme', new Slug('acme'), null, null, null, null, 0, true, $now),
            null,
            null,
            null,
            null,
            0,
            false,
            false,
            true,
            $now,
        );
    }
}
