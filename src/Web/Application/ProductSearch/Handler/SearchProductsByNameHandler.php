<?php

declare(strict_types=1);

namespace App\Web\Application\ProductSearch\Handler;

use App\Web\Application\ProductSearch\Interface\ProductSearchQueryInterface;
use App\Web\Application\ProductSearch\Output\ProductSearchResult;

final readonly class SearchProductsByNameHandler
{
    public const int MIN_QUERY_LENGTH = 4;

    public const int MAX_QUERY_LENGTH = 100;

    public const int RESULT_LIMIT = 8;

    public function __construct(private ProductSearchQueryInterface $productSearch)
    {
    }

    public function __invoke(string $query): ProductSearchResult
    {
        $query = trim($query);
        if (mb_strlen($query) < self::MIN_QUERY_LENGTH) {
            return new ProductSearchResult([], false);
        }

        if (mb_strlen($query) > self::MAX_QUERY_LENGTH) {
            $query = mb_substr($query, 0, self::MAX_QUERY_LENGTH);
        }

        return new ProductSearchResult(
            $this->productSearch->searchVisibleByName($query, self::RESULT_LIMIT),
            true,
        );
    }
}
