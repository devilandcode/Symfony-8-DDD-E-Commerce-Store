<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage\Interface;

use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Output\CatalogBrandView;
use App\Web\Application\CatalogPage\Output\CatalogCategoryView;
use App\Web\Application\CatalogPage\Output\CatalogCharacteristicFilterView;
use App\Web\Application\CatalogPage\Output\CatalogPriceBounds;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;

interface CatalogPageQueryInterface
{
    /** @return list<CatalogCategoryView> */
    public function findActiveCategories(): array;

    /** @return list<CatalogBrandView> */
    public function findActiveBrands(?string $categorySlug): array;

    /** @return list<CatalogCharacteristicFilterView> */
    public function findFilterableCharacteristics(string $categorySlug): array;

    public function findPriceBounds(?string $categorySlug): ?CatalogPriceBounds;

    public function findProducts(
        ?string $categorySlug,
        CatalogPageFilters $filters,
        PageNumber $page,
        int $pageSize,
    ): CatalogProductPage;
}
