<?php

declare(strict_types=1);

namespace App\Web\Application\ProductSearch\Output;

/** Outcome of a header search. A query that is too short does not search. */
final readonly class ProductSearchResult
{
    /**
     * @param list<ProductSearchHitView> $products
     */
    public function __construct(
        public array $products,
        public bool $wasSearched,
    ) {
    }
}
