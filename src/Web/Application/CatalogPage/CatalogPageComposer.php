<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage;

use App\Catalog\Application\Category\FrontUseCases\Output\ViewCategoryDTO;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Interface\CatalogPageQueryInterface;
use App\Web\Application\CatalogPage\Output\ViewCatalogPageDTO;

/**
 * Assembles the parts shared by the root and category catalog pages:
 * sidebar data, the product page and the configured page size.
 */
final readonly class CatalogPageComposer
{
    public function __construct(
        private CatalogPageQueryInterface $catalogQuery,
        private ListContentSettingHandler $listContentSetting,
    ) {
    }

    public function compose(
        ViewPageDTO|ViewCategoryDTO $page,
        ?string $categorySlug,
        CatalogPageFilters $filters,
        PageNumber $pageNumber,
    ): ViewCatalogPageDTO {
        // The root page filters by category ids; a category page is already scoped by its slug
        // and offers characteristic filters instead. Price applies on both.
        $productFilters = null === $categorySlug
            ? new CatalogPageFilters(
                categoryIds: $filters->categoryIds,
                brandIds: $filters->brandIds,
                minimumPriceMinor: $filters->minimumPriceMinor,
                maximumPriceMinor: $filters->maximumPriceMinor,
            )
            : new CatalogPageFilters(
                brandIds: $filters->brandIds,
                characteristicValues: $filters->characteristicValues,
                minimumPriceMinor: $filters->minimumPriceMinor,
                maximumPriceMinor: $filters->maximumPriceMinor,
            );

        return new ViewCatalogPageDTO(
            page: $page,
            categorySlug: $categorySlug,
            categories: $this->catalogQuery->findActiveCategories(),
            brands: $this->catalogQuery->findActiveBrands($categorySlug),
            characteristics: null === $categorySlug
                ? []
                : $this->catalogQuery->findFilterableCharacteristics($categorySlug),
            productPage: $this->catalogQuery->findProducts(
                $categorySlug,
                $productFilters,
                $pageNumber,
                ($this->listContentSetting)()->productsLimit(),
            ),
            filters: $filters,
            priceBounds: $this->catalogQuery->findPriceBounds($categorySlug),
        );
    }
}
