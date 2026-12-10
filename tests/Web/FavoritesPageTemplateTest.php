<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use App\Web\Application\FavoritePage\Output\FavoritePageView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class FavoritesPageTemplateTest extends KernelTestCase
{
    public function testItRendersProductCardsAndPaginationWithoutFiltersOrSliders(): void
    {
        $html = $this->render($this->page(
            products: [new CatalogProductView(4, 'Loved serum', 'Brand', null, '15.00 EUR', null, true, false, 'loved-serum')],
            totalProducts: 8,
            currentPage: 2,
            totalPages: 3,
        ), '/favorites?page=2');

        self::assertStringContainsString('Favorites', $html);
        self::assertStringContainsString('Loved serum', $html);
        self::assertStringContainsString('15.00 EUR', $html);
        self::assertStringContainsString('_js-favorite', $html);
        self::assertStringContainsString('data-product-id="4"', $html);
        self::assertStringContainsString('class="w-pagination mt-30"', $html);
        self::assertStringContainsString('aria-current="page"', $html);
        self::assertStringContainsString('page=1', $html);
        self::assertStringContainsString('page=3', $html);
        self::assertStringContainsString('row-catalog-list', $html);
        self::assertStringNotContainsString('catalog-aside-filters', $html);
        self::assertStringNotContainsString('w-catalog-aside-filters', $html);
        self::assertStringNotContainsString('owl-carousel', $html);
        self::assertStringNotContainsString('our recommendations', $html);
        self::assertStringNotContainsString('_range-slider', $html);
    }

    public function testEmptyListShowsAMessageWithoutPaginationFiltersOrSliders(): void
    {
        $html = $this->render($this->page(products: [], totalProducts: 0, currentPage: 1, totalPages: 0), '/favorites');

        self::assertStringContainsString('You have no favorite products.', $html);
        self::assertStringContainsString('Favorites', $html);
        self::assertStringNotContainsString('w-pagination', $html);
        self::assertStringNotContainsString('catalog-aside-filters', $html);
        self::assertStringNotContainsString('owl-carousel', $html);
        self::assertStringNotContainsString('our recommendations', $html);
    }

    public function testHeaderHeartsOpenTheFavoritesPage(): void
    {
        self::bootKernel();
        $request = Request::create('/');
        $request->attributes->set('_route', 'index');
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = static::getContainer()->get('twig')->render('general/header.html.twig');
        } finally {
            $requestStack->pop();
        }

        self::assertSame(2, substr_count($html, 'href="/favorites"'));
        self::assertSame(2, substr_count($html, 'mobile-btn__link fcm fav'));
        self::assertStringContainsString('class="count"', $html);
    }

    /**
     * @param list<CatalogProductView> $products
     */
    private function page(array $products, int $totalProducts, int $currentPage, int $totalPages): FavoritePageView
    {
        return new FavoritePageView(
            title: 'Favorites',
            h1: 'Favorites',
            seo_title: 'Favorites',
            seo_description: '',
            productPage: new CatalogProductPage($products, $totalProducts, $currentPage, 5, $totalPages),
        );
    }

    private function render(FavoritePageView $favorites, string $uri): string
    {
        self::bootKernel();
        $request = Request::create($uri);
        $request->attributes->set('_route', 'favorite.index');
        $request->attributes->set('_route_params', []);
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            return static::getContainer()->get('twig')
                ->load('favorites.html.twig')
                ->renderBlock('content', ['favorites' => $favorites]);
        } finally {
            $requestStack->pop();
        }
    }
}
