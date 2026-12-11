<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage\Output;

use App\Web\Application\CatalogPage\Output\CatalogBrandView;
use App\Web\Application\CatalogPage\Output\CatalogCategoryView;
use App\Web\Application\CatalogPage\Output\CatalogCharacteristicFilterView;
use App\Web\Application\CatalogPage\Output\CatalogPriceBounds;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Catalog\Application\Category\FrontUseCases\Output\ViewCategoryDTO;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use App\Web\Application\CatalogPage\Input\CatalogPageFilters;

final readonly class ViewCatalogPageDTO
{
    /**
     * @param list<CatalogCategoryView> $categories
     * @param list<CatalogBrandView> $brands
     * @param list<CatalogCharacteristicFilterView> $characteristics
     */
    public function __construct(
        public ViewPageDTO|ViewCategoryDTO $page,
        public ?string $categorySlug,
        public array $categories,
        public array $brands,
        public array $characteristics,
        public CatalogProductPage $productPage,
        public CatalogPageFilters $filters,
        public ?CatalogPriceBounds $priceBounds = null,
    ) {
    }
}
