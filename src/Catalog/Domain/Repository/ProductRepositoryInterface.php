<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Repository;

use App\Catalog\Domain\Entity\Product;
use App\Shared\Domain\ValueObject\Slug;

interface ProductRepositoryInterface
{
    /** @return list<Product> */
    public function findAll(): array;

    public function findById(int $id): ?Product;

    /**
     * Loads the product and locks its row (SELECT ... FOR UPDATE) until the surrounding transaction ends.
     * Must run inside a transaction.
     */
    public function lockById(int $id): ?Product;

    public function findBySlug(Slug $slug): ?Product;

    /**
     * Visible products assigned directly to the category (the scope of its catalog page),
     * excluding one product, in catalog order. See Product::isVisible().
     *
     * @return list<Product>
     */
    public function findVisibleInCategory(int $categoryId, int $excludedProductId, int $limit): array;

    /**
     * Visible products assigned directly to the other child categories of the parent category,
     * excluding the given child category and the parent itself, in catalog order. See Product::isVisible().
     *
     * @return list<Product>
     */
    public function findVisibleInSiblingCategories(int $parentCategoryId, int $excludedCategoryId, int $limit): array;

    /**
     * Loads the products and locks their rows (SELECT ... FOR UPDATE) until the surrounding transaction ends,
     * in ascending id order so concurrent callers cannot deadlock. Must run inside a transaction.
     * Missing ids are absent from the result. Used when an order locks several product rows at once.
     *
     * @param list<int> $ids
     *
     * @return array<int, Product> indexed by product id
     */
    public function lockByIds(array $ids): array;

    public function save(Product $product): void;

    public function delete(Product $product): void;
}
