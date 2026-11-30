<?php

declare(strict_types=1);

namespace App\Web\Application\ProductPage\Handler;

use App\Catalog\Application\Product\FrontUseCases\Exception\ProductNotFoundException;
use App\Catalog\Application\Product\FrontUseCases\FindBySlug\FindProductBySlugHandler;
use App\Catalog\Application\Product\FrontUseCases\Input\ListRelatedProductsDTO;
use App\Catalog\Application\Product\FrontUseCases\ListRelated\ListRelatedProductsHandler;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\ProductPage\Output\ViewProductPageDTO;

final readonly class GetProductPageHandler
{
    public function __construct(
        private FindProductBySlugHandler $findProductBySlug,
        private ListRelatedProductsHandler $listRelatedProducts,
        private ListContentSettingHandler $listContentSetting,
    ) {
    }

    /**
     * @throws ProductNotFoundException
     */
    public function __invoke(string $slug): ViewProductPageDTO
    {
        try {
            $productSlug = new Slug($slug);
        } catch (\InvalidArgumentException) {
            throw ProductNotFoundException::withSlug($slug);
        }

        $product = ($this->findProductBySlug)($productSlug);

        return new ViewProductPageDTO(
            product: $product,
            relatedProducts: ($this->listRelatedProducts)(new ListRelatedProductsDTO(
                productId: $product->id,
                categoryId: $product->category->id,
                parentCategoryId: $product->category->parentId,
                limit: ($this->listContentSetting)()->productsLimit(),
            )),
        );
    }
}
