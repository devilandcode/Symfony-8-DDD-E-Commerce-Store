<?php

declare(strict_types=1);

namespace App\Web\Application\FavoritePage\Interface;

use App\Web\Application\CatalogPage\Output\CatalogProductView;

/** Storefront port: visible catalog cards for a set of favorite product ids. */
interface FavoriteProductCardQueryInterface
{
    /**
     * Cards for products that still exist and are visible in the catalog.
     * Missing and hidden products are omitted. The caller restores favorite order.
     *
     * @param list<int> $productIds
     *
     * @return array<int, CatalogProductView>
     */
    public function findVisibleByIds(array $productIds): array;
}
