<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\ListRelated;

use App\Catalog\Application\Product\FrontUseCases\Input\ListRelatedProductsDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCardDTO;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Related products for a product page: other visible products of the same category,
 * then visible products of the sibling categories, then visible products of the parent category.
 * The current product is excluded. A product without a parent category stays inside its own category.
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

        $products = $this->productRepository->findVisibleInCategory($data->categoryId, $data->productId, $data->limit);
        if (null === $data->parentCategoryId || count($products) >= $data->limit) {
            return array_map(ViewProductCardDTO::fromProduct(...), $products);
        }

        $products = [
            ...$products,
            ...$this->productRepository->findVisibleInSiblingCategories(
                $data->parentCategoryId,
                $data->categoryId,
                $data->limit - count($products),
            ),
        ];
        if (count($products) >= $data->limit) {
            return array_map(ViewProductCardDTO::fromProduct(...), $products);
        }

        $products = [
            ...$products,
            ...$this->productRepository->findVisibleInCategory(
                $data->parentCategoryId,
                $data->productId,
                $data->limit - count($products),
            ),
        ];

        return array_map(ViewProductCardDTO::fromProduct(...), $products);
    }
}
