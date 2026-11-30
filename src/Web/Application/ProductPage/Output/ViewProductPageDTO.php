<?php

declare(strict_types=1);

namespace App\Web\Application\ProductPage\Output;

use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCardDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductDTO;

final readonly class ViewProductPageDTO
{
    /**
     * @param list<ViewProductCardDTO> $relatedProducts
     */
    public function __construct(
        public ViewProductDTO $product,
        public array $relatedProducts,
    ) {
    }
}
