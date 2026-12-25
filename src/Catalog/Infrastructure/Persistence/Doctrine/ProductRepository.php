<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence\Doctrine;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Domain\ValueObject\Slug;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use LogicException;

final readonly class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findAll(): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('product', 'category', 'brand')
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->join('product.brand', 'brand')
            ->orderBy('product.pos', \SortDirection::Ascending)
            ->addOrderBy('product.title', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function findById(int $id): ?Product
    {
        $product = $this->entityManager->createQueryBuilder()
            ->select('product', 'category', 'brand', 'assignments', 'characteristic')
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->join('product.brand', 'brand')
            ->leftJoin('product.characteristicAssignments', 'assignments')
            ->leftJoin('assignments.characteristic', 'characteristic')
            ->where('product.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        if (null !== $product && !$product instanceof Product) {
            throw new LogicException('The product repository returned an unexpected entity.');
        }

        return $product;
    }

    public function lockById(int $id): ?Product
    {
        $product = $this->entityManager->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product')
            ->where('product.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
            
        if (null !== $product && !$product instanceof Product) {
            throw new LogicException('The product repository returned an unexpected entity.');
        }

        return $product;
    }

    public function findBySlug(Slug $slug): ?Product
    {
        $product = $this->entityManager->createQueryBuilder()
            ->select('product', 'category', 'parent', 'brand', 'assignments', 'characteristic', 'categoryAssignments', 'categoryCharacteristic')
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'parent')
            ->join('product.brand', 'brand')
            ->leftJoin('product.characteristicAssignments', 'assignments')
            ->leftJoin('assignments.characteristic', 'characteristic')
            ->leftJoin('category.characteristics', 'categoryAssignments')
            ->leftJoin('categoryAssignments.characteristic', 'categoryCharacteristic')
            ->where('product.slug.value = :slug')
            ->setParameter('slug', $slug->toString())
            ->getQuery()
            ->getOneOrNullResult();
        if (null !== $product && !$product instanceof Product) {
            throw new LogicException('The product repository returned an unexpected entity.');
        }

        return $product;
    }

    public function findVisibleInCategory(int $categoryId, int $excludedProductId, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        return $this->entityManager->createQueryBuilder()
            ->select('product', 'brand')
            ->from(Product::class, 'product')
            ->join('product.brand', 'brand')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'parent')
            ->where('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('(parent.id IS NULL OR parent.is_active = true)')
            ->andWhere('category.id = :categoryId')
            ->andWhere('product.id <> :excludedProductId')
            ->setParameter('categoryId', $categoryId)
            ->setParameter('excludedProductId', $excludedProductId)
            ->orderBy('product.pos', \SortDirection::Ascending)
            ->addOrderBy('product.title', \SortDirection::Ascending)
            ->addOrderBy('product.id', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findVisibleInSiblingCategories(int $parentCategoryId, int $excludedCategoryId, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        return $this->entityManager->createQueryBuilder()
            ->select('product', 'brand')
            ->from(Product::class, 'product')
            ->join('product.brand', 'brand')
            ->join('product.category', 'category')
            ->join('category.parent', 'parent')
            ->where('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('parent.is_active = true')
            ->andWhere('parent.id = :parentCategoryId')
            ->andWhere('category.id <> :excludedCategoryId')
            ->setParameter('parentCategoryId', $parentCategoryId)
            ->setParameter('excludedCategoryId', $excludedCategoryId)
            ->orderBy('product.pos', \SortDirection::Ascending)
            ->addOrderBy('product.title', \SortDirection::Ascending)
            ->addOrderBy('product.id', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function lockByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /** @var array<int, Product> $products */
        $products = $this->entityManager->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product', 'product.id')
            ->where('product.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('product.id', \SortDirection::Ascending)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        return $products;
    }

    public function save(Product $product): void
    {
        $this->entityManager->persist($product);
    }

    public function delete(Product $product): void
    {
        $this->entityManager->remove($product);
    }
}
