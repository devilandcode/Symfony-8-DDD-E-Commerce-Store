<?php

declare(strict_types=1);

namespace App\Web\Application\FavoritePage\Output;

use App\Web\Application\CatalogPage\Output\CatalogProductPage;

/** Read model for the favorites catalog page. */
final readonly class FavoritePageView
{
    public function __construct(
        public string $title,
        public ?string $h1,
        public string $seo_title,
        public string $seo_description,
        public CatalogProductPage $productPage,
    ) {
    }
}
