<?php

declare(strict_types=1);

namespace App\Tests\Favorite\Application;

use App\Favorite\Application\FrontUseCases\AddToFavorites\AddToFavoritesHandler;
use App\Favorite\Application\FrontUseCases\Exception\ProductNotFavoritableException;
use App\Favorite\Application\FrontUseCases\Exception\ProductNotFoundException;
use App\Favorite\Application\FrontUseCases\GetFavoriteSummary\GetFavoriteSummaryHandler;
use App\Favorite\Application\FrontUseCases\Input\FavoriteProductDTO;
use App\Favorite\Application\FrontUseCases\Output\FavoritableProductDTO;
use App\Favorite\Application\FrontUseCases\RemoveFromFavorites\RemoveFromFavoritesHandler;
use App\Favorite\Domain\Exception\ProductNotInFavoritesException;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use App\Tests\Favorite\Double\FakeOwnerProvider;
use App\Tests\Favorite\Double\FakeProductProvider;
use App\Tests\Favorite\Double\InMemoryFavoriteRepository;
use App\Tests\Ordering\Double\ImmediateTransaction;
use PHPUnit\Framework\TestCase;

final class AddAndRemoveFavoriteHandlerTest extends TestCase
{
    private InMemoryFavoriteRepository $favorites;
    private FakeOwnerProvider $owners;
    private ImmediateTransaction $transaction;
    private AddToFavoritesHandler $add;
    private RemoveFromFavoritesHandler $remove;

    protected function setUp(): void
    {
        $this->favorites = new InMemoryFavoriteRepository();
        $this->owners = new FakeOwnerProvider(FavoriteOwner::guest(hash('sha256', 'guest')));
        $products = new FakeProductProvider([
            1 => new FavoritableProductDTO(1, true),
            2 => new FavoritableProductDTO(2, false),
            3 => new FavoritableProductDTO(3, true),
        ]);
        $this->transaction = new ImmediateTransaction();
        $this->add = new AddToFavoritesHandler($this->favorites, $this->owners, $products, $this->transaction);
        $this->remove = new RemoveFromFavoritesHandler($this->favorites, $this->owners, $this->transaction);
    }

    public function testCreatesListAndReturnsTheProductCount(): void
    {
        $summary = ($this->add)(new FavoriteProductDTO(1));

        self::assertSame(1, $summary->count);
        self::assertTrue($summary->contains(1));
        self::assertCount(1, $this->favorites->all());
        self::assertSame(1, $this->transaction->committed);
    }

    public function testAddingTheSameProductTwiceKeepsASingleItemAndTheSameCount(): void
    {
        ($this->add)(new FavoriteProductDTO(1));
        $summary = ($this->add)(new FavoriteProductDTO(1));

        self::assertSame(1, $summary->count);
        self::assertCount(1, $this->favorites->all());
        self::assertCount(1, $this->favorites->all()[0]->getItems());
    }

    public function testUnknownProductIsRejectedWithoutPersisting(): void
    {
        try {
            ($this->add)(new FavoriteProductDTO(404));
            self::fail('Expected exception.');
        } catch (ProductNotFoundException) {
        }

        self::assertSame([], $this->favorites->all());
        self::assertSame(0, $this->transaction->committed);
        self::assertSame(0, $this->owners->resolveCalls, 'No guest identity must be created for a rejected request.');
    }

    public function testHiddenProductCannotBeFavorited(): void
    {
        try {
            ($this->add)(new FavoriteProductDTO(2));
            self::fail('Expected exception.');
        } catch (ProductNotFavoritableException) {
        }

        self::assertSame([], $this->favorites->all());
        self::assertSame(0, $this->transaction->committed);
        self::assertSame(0, $this->owners->resolveCalls);
    }

    public function testRemoveDropsTheProductAndLowersTheCount(): void
    {
        ($this->add)(new FavoriteProductDTO(1));
        ($this->add)(new FavoriteProductDTO(3));
        $this->transaction->committed = 0;

        $summary = ($this->remove)(new FavoriteProductDTO(1));

        self::assertSame(1, $summary->count);
        self::assertFalse($summary->contains(1));
        self::assertTrue($summary->contains(3));
        self::assertSame(1, $this->transaction->committed);
    }

    public function testRemovingAMissingProductIsRejected(): void
    {
        ($this->add)(new FavoriteProductDTO(1));

        $this->expectException(ProductNotInFavoritesException::class);

        ($this->remove)(new FavoriteProductDTO(99));
    }

    public function testSummaryHandlerReadsOnlyTheCurrentOwnersList(): void
    {
        ($this->add)(new FavoriteProductDTO(1));
        $summaryHandler = new GetFavoriteSummaryHandler($this->favorites, $this->owners);

        self::assertSame(1, $summaryHandler()->count);

        $this->owners->current = FavoriteOwner::guest(hash('sha256', 'someone else'));
        self::assertSame(0, $summaryHandler()->count);

        $this->owners->current = null;
        self::assertSame(0, $summaryHandler()->count);
    }
}
