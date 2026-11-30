<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\ListRelated;

use App\Catalog\Application\Product\FrontUseCases\Input\ListRelatedProductsDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCardDTO;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Related products are the visible products of the sibling categories (the other child categories
 * of the parent category), or the other products of the product's own category when it is top-level.
 */
final readonly class ListRelatedProductsHandler
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    /** @return list<ViewProductCardDTO> */
    public function __invoke(ListRelatedProductsDTO $data): array
    {
        if (0 === $data->limit) {
            return [];
        }

        $products = null === $data->parentCategoryId
            ? $this->productRepository->findVisibleInCategory($data->categoryId, $data->productId, $data->limit)
            : $this->productRepository->findVisibleInSiblingCategories(
                $data->parentCategoryId,
                $data->categoryId,
                $data->limit,
            );

        return array_map(ViewProductCardDTO::fromProduct(...), $products);
    }
}
