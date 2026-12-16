<?php

declare(strict_types=1);

namespace App\Web\Application\ProductSearch\Interface;

use App\Web\Application\ProductSearch\Output\ProductSearchHitView;

interface ProductSearchQueryInterface
{
    /**
     * Visible products whose name contains the term, case-insensitively.
     *
     * @return list<ProductSearchHitView>
     */
    public function searchVisibleByName(string $name, int $limit): array;
}
