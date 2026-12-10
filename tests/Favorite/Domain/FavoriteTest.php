<?php

declare(strict_types=1);

namespace App\Tests\Favorite\Domain;

use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\Exception\ProductNotInFavoritesException;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use PHPUnit\Framework\TestCase;

final class FavoriteTest extends TestCase
{
    public function testNewListIsEmptyAndKeepsItsOwner(): void
    {
        $owner = FavoriteOwner::user(5);
        $favorite = Favorite::create($owner, new \DateTimeImmutable());

        self::assertTrue($favorite->isEmpty());
        self::assertSame(0, $favorite->count());
        self::assertSame([], $favorite->getProductIds());
        self::assertTrue($favorite->getOwner()->equals($owner));
    }

    public function testCountIsTheNumberOfProducts(): void
    {
        $favorite = $this->guestList();

        $favorite->addProduct(10, new \DateTimeImmutable());
        $favorite->addProduct(11, new \DateTimeImmutable());

        self::assertSame(2, $favorite->count());
        self::assertCount(2, $favorite->getItems());
        self::assertSame([10, 11], $favorite->getProductIds());
        self::assertTrue($favorite->containsProduct(10));
        self::assertFalse($favorite->containsProduct(99));
    }

    public function testAddingTheSameProductDoesNotCreateASecondItem(): void
    {
        $favorite = $this->guestList();
        $createdAt = new \DateTimeImmutable('2026-12-10 10:00:00');
        $favorite->addProduct(10, $createdAt);

        $favorite->addProduct(10, new \DateTimeImmutable('2026-12-10 11:00:00'));

        self::assertSame(1, $favorite->count());
        self::assertCount(1, $favorite->getItems());
        self::assertSame($createdAt, $favorite->getUpdatedAt());
    }

    public function testRemoveDropsTheProduct(): void
    {
        $favorite = $this->guestList();
        $favorite->addProduct(10, new \DateTimeImmutable());
        $favorite->addProduct(11, new \DateTimeImmutable());

        $favorite->removeProduct(10, new \DateTimeImmutable());

        self::assertSame(1, $favorite->count());
        self::assertSame([11], $favorite->getProductIds());
        self::assertFalse($favorite->containsProduct(10));
    }

    public function testRemovingAMissingProductIsRejected(): void
    {
        $favorite = $this->guestList();
        $favorite->addProduct(10, new \DateTimeImmutable());

        $this->expectException(ProductNotInFavoritesException::class);

        $favorite->removeProduct(99, new \DateTimeImmutable());
    }

    private function guestList(): Favorite
    {
        return Favorite::create(FavoriteOwner::guest(hash('sha256', 'guest')), new \DateTimeImmutable());
    }
}
