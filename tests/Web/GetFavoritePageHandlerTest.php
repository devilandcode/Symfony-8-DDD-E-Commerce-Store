<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Favorite\Application\FrontUseCases\GetFavoriteSummary\GetFavoriteSummaryHandler;
use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\ValueObject\ContentSettings;
use App\Tests\Favorite\Double\FakeOwnerProvider;
use App\Tests\Favorite\Double\InMemoryFavoriteRepository;
use App\Tests\Setting\Double\InMemorySettingSectionRepository;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use App\Web\Application\FavoritePage\Handler\GetFavoritePageHandler;
use App\Web\Application\FavoritePage\Interface\FavoriteProductCardQueryInterface;
use PHPUnit\Framework\TestCase;

final class GetFavoritePageHandlerTest extends TestCase
{
    public function testEmptyListHasNoPages(): void
    {
        $page = $this->handler(pageSize: 2)(new PageNumber(1));

        self::assertSame('Favorites', $page->title);
        self::assertSame([], $page->productPage->products);
        self::assertSame(0, $page->productPage->totalProducts);
        self::assertSame(1, $page->productPage->currentPage);
        self::assertSame(2, $page->productPage->pageSize);
        self::assertSame(0, $page->productPage->totalPages);
    }

    public function testPaginationKeepsFavoriteOrderAndSkipsMissingProducts(): void
    {
        $owner = FavoriteOwner::guest(hash('sha256', 'guest'));
        $favorite = Favorite::create($owner, new \DateTimeImmutable('2026-12-10T12:00:00Z'));
        $favorite->addProduct(10, new \DateTimeImmutable('2026-12-10T12:00:00Z'));
        $favorite->addProduct(20, new \DateTimeImmutable('2026-12-10T12:01:00Z'));
        $favorite->addProduct(30, new \DateTimeImmutable('2026-12-10T12:02:00Z'));
        $favorite->addProduct(40, new \DateTimeImmutable('2026-12-10T12:03:00Z'));

        $repository = new InMemoryFavoriteRepository();
        $repository->save($favorite);

        $handler = $this->handler(
            pageSize: 2,
            owner: $owner,
            repository: $repository,
            cards: [
                40 => $this->card(40, 'Newest'),
                10 => $this->card(10, 'Oldest'),
                30 => $this->card(30, 'Third'),
            ],
        );

        $firstPage = $handler(new PageNumber(1));
        $secondPage = $handler(new PageNumber(2));

        self::assertSame(['Oldest', 'Third'], array_map(
            static fn (CatalogProductView $product): string => $product->title,
            $firstPage->productPage->products,
        ));
        self::assertSame(3, $firstPage->productPage->totalProducts);
        self::assertSame(2, $firstPage->productPage->totalPages);
        self::assertSame(['Newest'], array_map(
            static fn (CatalogProductView $product): string => $product->title,
            $secondPage->productPage->products,
        ));
        self::assertSame(2, $secondPage->productPage->currentPage);
    }

    public function testAPagePastTheEndIsEmptyButKeepsTheTotals(): void
    {
        $owner = FavoriteOwner::guest(hash('sha256', 'guest'));
        $favorite = Favorite::create($owner, new \DateTimeImmutable('2026-12-10T12:00:00Z'));
        $favorite->addProduct(10, new \DateTimeImmutable('2026-12-10T12:00:00Z'));
        $repository = new InMemoryFavoriteRepository();
        $repository->save($favorite);

        $page = $this->handler(
            pageSize: 2,
            owner: $owner,
            repository: $repository,
            cards: [10 => $this->card(10, 'Only')],
        )(new PageNumber(3));

        self::assertSame([], $page->productPage->products);
        self::assertSame(1, $page->productPage->totalProducts);
        self::assertSame(1, $page->productPage->totalPages);
        self::assertSame(3, $page->productPage->currentPage);
    }

    /**
     * @param array<int, CatalogProductView> $cards
     */
    private function handler(
        int $pageSize,
        ?FavoriteOwner $owner = null,
        ?InMemoryFavoriteRepository $repository = null,
        array $cards = [],
    ): GetFavoritePageHandler {
        $settings = new InMemorySettingSectionRepository();
        $settings->save(new SettingSection(new ContentSettings(productsCount: (string) $pageSize)));

        return new GetFavoritePageHandler(
            new GetFavoriteSummaryHandler(
                $repository ?? new InMemoryFavoriteRepository(),
                new FakeOwnerProvider($owner),
            ),
            new class($cards) implements FavoriteProductCardQueryInterface {
                /** @param array<int, CatalogProductView> $cards */
                public function __construct(private array $cards)
                {
                }

                public function findVisibleByIds(array $productIds): array
                {
                    $found = [];
                    foreach ($productIds as $productId) {
                        if (isset($this->cards[$productId])) {
                            $found[$productId] = $this->cards[$productId];
                        }
                    }

                    return array_reverse($found, true);
                }
            },
            new ListContentSettingHandler($settings),
        );
    }

    private function card(int $id, string $title): CatalogProductView
    {
        return new CatalogProductView($id, $title, 'Brand', null, '10.00 EUR', null, false, false, 'product-'.$id);
    }
}
