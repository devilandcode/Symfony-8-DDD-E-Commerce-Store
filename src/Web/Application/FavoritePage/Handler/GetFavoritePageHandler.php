<?php

declare(strict_types=1);

namespace App\Web\Application\FavoritePage\Handler;

use App\Favorite\Application\FrontUseCases\GetFavoriteSummary\GetFavoriteSummaryHandler;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use App\Web\Application\FavoritePage\Interface\FavoriteProductCardQueryInterface;
use App\Web\Application\FavoritePage\Output\FavoritePageView;

final readonly class GetFavoritePageHandler
{
    public function __construct(
        private GetFavoriteSummaryHandler $favoriteSummary,
        private FavoriteProductCardQueryInterface $productCards,
        private ListContentSettingHandler $listContentSetting,
    ) {
    }

    public function __invoke(PageNumber $pageNumber): FavoritePageView
    {
        $pageSize = ($this->listContentSetting)()->productsLimit();
        $productIds = ($this->favoriteSummary)()->productIds;
        $cardsById = [] === $productIds ? [] : $this->productCards->findVisibleByIds($productIds);

        $visible = [];
        foreach ($productIds as $productId) {
            if (isset($cardsById[$productId])) {
                $visible[] = $cardsById[$productId];
            }
        }

        return new FavoritePageView(
            title: 'Favorites',
            h1: 'Favorites',
            seo_title: 'Favorites',
            seo_description: '',
            productPage: self::paginate($visible, $pageNumber, $pageSize),
        );
    }

    /**
     * @param list<CatalogProductView> $products
     */
    private static function paginate(array $products, PageNumber $page, int $pageSize): CatalogProductPage
    {
        if ($pageSize < 0) {
            throw new \InvalidArgumentException('Favorites page size cannot be negative.');
        }

        $totalProducts = \count($products);
        if (0 === $pageSize) {
            return new CatalogProductPage([], $totalProducts, $page->value, 0, 0);
        }

        if ($page->value - 1 > intdiv(PHP_INT_MAX, $pageSize)) {
            throw new \InvalidArgumentException('The requested favorites page is too large.');
        }

        $totalPages = intdiv($totalProducts, $pageSize) + (0 === $totalProducts % $pageSize ? 0 : 1);

        return new CatalogProductPage(
            products: \array_values(\array_slice($products, ($page->value - 1) * $pageSize, $pageSize)),
            totalProducts: $totalProducts,
            currentPage: $page->value,
            pageSize: $pageSize,
            totalPages: $totalPages,
        );
    }
}
