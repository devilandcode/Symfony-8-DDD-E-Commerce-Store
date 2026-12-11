<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Persistence\Doctrine;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\CategoryCharacteristic;
use App\Catalog\Domain\Entity\Product;
use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Interface\CatalogPageQueryInterface;
use App\Web\Application\CatalogPage\Output\CatalogBrandView;
use App\Web\Application\CatalogPage\Output\CatalogCategoryView;
use App\Web\Application\CatalogPage\Output\CatalogCharacteristicFilterView;
use App\Web\Application\CatalogPage\Output\CatalogPriceBounds;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use App\Web\Infrastructure\Money\PriceFormatter;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

final readonly class CatalogPageQuery implements CatalogPageQueryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PriceFormatter $priceFormatter,
    ) {
    }

    public function findActiveCategories(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select(
                'category.id AS id',
                'category.title AS title',
                'category.slug.value AS slug',
                'parent.slug.value AS parentSlug',
            )
            ->from(Category::class, 'category')
            ->leftJoin('category.parent', 'parent')
            ->where('category.is_active = true')
            ->andWhere('(category.parent IS NULL OR parent.is_active = true)')
            ->orderBy('category.level', \SortDirection::Ascending)
            ->addOrderBy('category.pos', \SortDirection::Ascending)
            ->addOrderBy('category.title', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();

        return array_map(
            static fn (array $row): CatalogCategoryView => new CatalogCategoryView(
                id: (int) $row['id'],
                title: (string) $row['title'],
                slug: (string) $row['slug'],
                parentSlug: null === $row['parentSlug'] ? null : (string) $row['parentSlug'],
            ),
            $rows,
        );
    }

    public function findActiveBrands(?string $categorySlug): array
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('brand.id AS id', 'brand.title AS title', 'brand.pos AS position')
            ->from(Brand::class, 'brand')
            ->join('brand.products', 'product')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'categoryParent')
            ->where('brand.is_active = true')
            ->andWhere('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('(categoryParent.id IS NULL OR categoryParent.is_active = true)')
            ->distinct();

        $this->restrictToCategoryTree($queryBuilder, $categorySlug);

        $rows = $queryBuilder
            ->orderBy('brand.pos', \SortDirection::Ascending)
            ->addOrderBy('brand.title', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();

        return array_map(
            static fn (array $row): CatalogBrandView => new CatalogBrandView(
                id: (int) $row['id'],
                title: (string) $row['title'],
            ),
            $rows,
        );
    }

    public function findFilterableCharacteristics(string $categorySlug): array
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'categoryParent')
            ->where('category.is_active = true')
            ->andWhere('product.isActive = true')
            ->andWhere('(categoryParent.id IS NULL OR categoryParent.is_active = true)');

        $this->restrictToCategoryTree($queryBuilder, $categorySlug);

        [, $productValueAlias, $characteristicAlias] = $this->joinFilterableCharacteristic($queryBuilder, 'Options');

        $rows = $queryBuilder
            ->select(
                $characteristicAlias.'.id AS id',
                $characteristicAlias.'.title AS title',
                $characteristicAlias.'.measure AS measure',
                $characteristicAlias.'.pos AS position',
                $productValueAlias.'.value AS value',
            )
            ->andWhere(sprintf("TRIM(%s.value) <> ''", $productValueAlias))
            ->distinct()
            ->orderBy($characteristicAlias.'.pos', \SortDirection::Ascending)
            ->addOrderBy($characteristicAlias.'.title', \SortDirection::Ascending)
            ->addOrderBy($productValueAlias.'.value', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();

        $characteristics = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $characteristics[$id] ??= [
                'title' => (string) $row['title'],
                'measure' => null === $row['measure'] ? null : (string) $row['measure'],
                'values' => [],
            ];
            $characteristics[$id]['values'][] = trim((string) $row['value']);
        }

        $views = [];
        foreach ($characteristics as $id => $characteristic) {
            $views[] = new CatalogCharacteristicFilterView(
                id: $id,
                title: $characteristic['title'],
                measure: $characteristic['measure'],
                values: array_values(array_unique($characteristic['values'])),
            );
        }

        return $views;
    }

    public function findPriceBounds(?string $categorySlug): ?CatalogPriceBounds
    {
        $row = $this->visibleProductQuery($categorySlug)
            ->select(
                'MIN(product.price.minorUnits) AS minimumMinorUnits',
                'MAX(product.price.minorUnits) AS maximumMinorUnits',
                'MIN(product.price.currencyCode) AS currencyCode',
            )
            ->getQuery()
            ->getSingleResult();

        if (null === $row['minimumMinorUnits'] || null === $row['maximumMinorUnits'] || null === $row['currencyCode']) {
            return null;
        }

        $currencyCode = (string) $row['currencyCode'];
        $fractionDigits = $this->priceFormatter->fractionDigits($currencyCode);
        $step = max(1, 10 ** $fractionDigits);
        $minimum = intdiv((int) $row['minimumMinorUnits'], $step) * $step;
        $maximum = intdiv((int) $row['maximumMinorUnits'] + $step - 1, $step) * $step;
        if ($maximum <= $minimum) {
            $maximum = $minimum + $step;
        }

        return new CatalogPriceBounds($minimum, $maximum, $currencyCode, $fractionDigits, $step);
    }

    public function findProducts(
        ?string $categorySlug,
        CatalogPageFilters $filters,
        PageNumber $page,
        int $pageSize,
    ): CatalogProductPage {
        if ($pageSize < 0) {
            throw new \InvalidArgumentException('Catalog page size cannot be negative.');
        }

        if (0 < $pageSize && $page->value - 1 > intdiv(PHP_INT_MAX, $pageSize)) {
            throw new \InvalidArgumentException('The requested catalog page is too large.');
        }

        $totalProducts = (int) $this->buildProductQuery($categorySlug, $filters)
            ->select('COUNT(DISTINCT product.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $products = [];
        if (0 < $pageSize) {
            $rows = $this->buildProductQuery($categorySlug, $filters)
                ->select(
                    'product.id AS id',
                    'product.title AS title',
                    'product.slug.value AS slug',
                    'brand.title AS brandTitle',
                    'product.image AS image',
                    'product.price.minorUnits AS priceMinorUnits',
                    'product.price.currencyCode AS currencyCode',
                    'product.oldPrice.minorUnits AS oldPriceMinorUnits',
                    'product.isNew AS isNew',
                    'product.isHit AS isHit',
                )
                ->orderBy('product.pos', \SortDirection::Ascending)
                ->addOrderBy('product.title', \SortDirection::Ascending)
                ->setFirstResult(($page->value - 1) * $pageSize)
                ->setMaxResults($pageSize)
                ->getQuery()
                ->getArrayResult();

            $products = array_map(
                fn (array $row): CatalogProductView => $this->mapProduct($row),
                $rows,
            );
        }

        $totalPages = 0 === $pageSize
            ? 0
            : intdiv($totalProducts, $pageSize) + (0 === $totalProducts % $pageSize ? 0 : 1);

        return new CatalogProductPage($products, $totalProducts, $page->value, $pageSize, $totalPages);
    }

    private function buildProductQuery(?string $categorySlug, CatalogPageFilters $filters): QueryBuilder
    {
        $queryBuilder = $this->visibleProductQuery($categorySlug)
            ->join('product.brand', 'brand');

        if ([] !== $filters->categoryIds) {
            $queryBuilder
                ->andWhere('category.id IN (:categoryIds)')
                ->setParameter('categoryIds', $filters->categoryIds);
        }

        if ([] !== $filters->brandIds) {
            $queryBuilder
                ->andWhere('brand.id IN (:brandIds)')
                ->setParameter('brandIds', $filters->brandIds);
        }

        if (null !== $filters->minimumPriceMinor) {
            $queryBuilder
                ->andWhere('product.price.minorUnits >= :minimumPriceMinor')
                ->setParameter('minimumPriceMinor', $filters->minimumPriceMinor);
        }

        if (null !== $filters->maximumPriceMinor) {
            $queryBuilder
                ->andWhere('product.price.minorUnits <= :maximumPriceMinor')
                ->setParameter('maximumPriceMinor', $filters->maximumPriceMinor);
        }

        $index = 0;
        foreach ($filters->characteristicValues as $characteristicId => $values) {
            [, $productValueAlias] = $this->joinFilterableCharacteristic($queryBuilder, (string) $index);
            $queryBuilder
                ->andWhere($productValueAlias.'.characteristic = :filterCharacteristicId'.$index)
                ->andWhere($productValueAlias.'.value IN (:filterValues'.$index.')')
                ->setParameter('filterCharacteristicId'.$index, $characteristicId)
                ->setParameter('filterValues'.$index, $values);

            ++$index;
        }

        return $queryBuilder;
    }

    private function visibleProductQuery(?string $categorySlug): QueryBuilder
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'categoryParent')
            ->where('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('(categoryParent.id IS NULL OR categoryParent.is_active = true)');

        $this->restrictToCategoryTree($queryBuilder, $categorySlug);

        return $queryBuilder;
    }

    /**
     * The opened category plus every descendant. A null slug leaves the catalog unscoped.
     */
    private function restrictToCategoryTree(QueryBuilder $queryBuilder, ?string $categorySlug): void
    {
        if (null === $categorySlug) {
            return;
        }

        $categoryIds = $this->categoryIdsWithDescendants($categorySlug);
        if ([] === $categoryIds) {
            $queryBuilder->andWhere('category.id = 0');

            return;
        }

        $queryBuilder
            ->andWhere('category.id IN (:listingCategoryIds)')
            ->setParameter('listingCategoryIds', $categoryIds);
    }

    /**
     * The opened category plus every descendant, so a parent listing includes
     * products assigned only to a child category.
     *
     * @return list<int>
     */
    private function categoryIdsWithDescendants(string $slug): array
    {
        /** @var list<array{id: int|string, slug: string, parentId: int|string|null}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('category.id AS id', 'category.slug.value AS slug', 'IDENTITY(category.parent) AS parentId')
            ->from(Category::class, 'category')
            ->getQuery()
            ->getArrayResult();

        $childrenByParent = [];
        $openedCategoryId = null;
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $parentId = null === $row['parentId'] ? null : (int) $row['parentId'];
            if ($slug === (string) $row['slug']) {
                $openedCategoryId = $id;
            }
            if (null !== $parentId) {
                $childrenByParent[$parentId][] = $id;
            }
        }

        if (null === $openedCategoryId) {
            return [];
        }

        $ids = [];
        $pending = [$openedCategoryId];
        while ([] !== $pending) {
            $current = array_pop($pending);
            if (isset($ids[$current])) {
                continue;
            }

            $ids[$current] = $current;
            foreach ($childrenByParent[$current] ?? [] as $childId) {
                $pending[] = $childId;
            }
        }

        return array_values($ids);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function joinFilterableCharacteristic(QueryBuilder $queryBuilder, string $suffix): array
    {
        $assignmentAlias = 'filterAssignment'.$suffix;
        $productValueAlias = 'filterValue'.$suffix;
        $characteristicAlias = 'filterCharacteristic'.$suffix;

        $queryBuilder
            ->join('product.characteristicAssignments', $productValueAlias)
            ->join($productValueAlias.'.characteristic', $characteristicAlias)
            ->join(
                CategoryCharacteristic::class,
                $assignmentAlias,
                'WITH',
                sprintf(
                    '%s.category = category AND %s.characteristic = %s',
                    $assignmentAlias,
                    $assignmentAlias,
                    $characteristicAlias,
                ),
            )
            ->andWhere($assignmentAlias.'.is_active = true')
            ->andWhere($assignmentAlias.'.in_filter = true')
            ->andWhere($characteristicAlias.'.is_active = true');

        return [$assignmentAlias, $productValueAlias, $characteristicAlias];
    }

    /** @param array<string, mixed> $row */
    private function mapProduct(array $row): CatalogProductView
    {
        $currencyCode = (string) $row['currencyCode'];
        return new CatalogProductView(
            id: (int) $row['id'],
            title: (string) $row['title'],
            brandTitle: (string) $row['brandTitle'],
            image: null === $row['image'] ? null : (string) $row['image'],
            price: $this->priceFormatter->format((int) $row['priceMinorUnits'], $currencyCode),
            oldPrice: null === $row['oldPriceMinorUnits']
                ? null
                : $this->priceFormatter->format((int) $row['oldPriceMinorUnits'], $currencyCode),
            isNew: (bool) $row['isNew'],
            isHit: (bool) $row['isHit'],
            slug: (string) $row['slug'],
        );
    }
}
