<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Persistence\Doctrine;

use App\Catalog\Domain\Entity\CategoryCharacteristic;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Entity\ProductCharacteristic;
use App\Web\Application\ProductSearch\Interface\ProductSearchQueryInterface;
use App\Web\Application\ProductSearch\Output\ProductSearchHitView;
use App\Web\Infrastructure\Money\PriceFormatter;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;

/**
 * Header search reads the same visible catalog as the product cards.
 * Volume is the active characteristic titled "Volume", shown as on the product page: value, then measure.
 */
final readonly class DoctrineProductSearchQuery implements ProductSearchQueryInterface
{
    private const string VOLUME_CHARACTERISTIC_TITLE = 'volume';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PriceFormatter $priceFormatter,
    ) {
    }

    public function searchVisibleByName(string $name, int $limit): array
    {
        $name = trim($name);
        if ($limit < 0) {
            throw new \InvalidArgumentException('Search result limit cannot be negative.');
        }

        if ('' === $name || 0 === $limit) {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select(
                'product.id AS id',
                'product.title AS title',
                'product.slug.value AS slug',
                'category.title AS categoryTitle',
                'product.image AS image',
                'product.price.minorUnits AS priceMinorUnits',
                'product.price.currencyCode AS currencyCode',
            )
            ->from(Product::class, 'product')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'categoryParent')
            ->where('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('(categoryParent.id IS NULL OR categoryParent.is_active = true)')
            ->andWhere("LOWER(product.title) LIKE LOWER(:term) ESCAPE '!'")
            ->setParameter('term', '%'.$this->escapeLike($name).'%')
            ->orderBy('product.pos', \SortDirection::Ascending)
            ->addOrderBy('product.title', \SortDirection::Ascending)
            ->addOrderBy('product.id', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        if ([] === $rows) {
            return [];
        }

        $volumes = $this->findVolumes(array_map(static fn (array $row): int => (int) $row['id'], $rows));

        return array_map(
            fn (array $row): ProductSearchHitView => $this->mapProduct($row, $volumes),
            $rows,
        );
    }

    /**
     * @param list<int> $productIds
     *
     * @return array<int, string>
     */
    private function findVolumes(array $productIds): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select(
                'product.id AS productId',
                'assignment.value AS value',
                'characteristic.measure AS measure',
            )
            ->from(ProductCharacteristic::class, 'assignment')
            ->join('assignment.product', 'product')
            ->join('assignment.characteristic', 'characteristic')
            ->join('product.category', 'category')
            ->join(
                CategoryCharacteristic::class,
                'categoryAssignment',
                Join::WITH,
                'categoryAssignment.category = category AND categoryAssignment.characteristic = characteristic',
            )
            ->where('product.id IN (:productIds)')
            ->andWhere('LOWER(characteristic.title) = :volumeTitle')
            ->andWhere('characteristic.is_active = true')
            ->andWhere('categoryAssignment.is_active = true')
            ->setParameter('productIds', $productIds)
            ->setParameter('volumeTitle', self::VOLUME_CHARACTERISTIC_TITLE)
            ->orderBy('characteristic.pos', \SortDirection::Ascending)
            ->addOrderBy('characteristic.id', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();

        $volumes = [];
        foreach ($rows as $row) {
            $productId = (int) $row['productId'];
            if (isset($volumes[$productId])) {
                continue;
            }

            $volume = $this->formatVolume((string) $row['value'], null === $row['measure'] ? null : (string) $row['measure']);
            if (null !== $volume) {
                $volumes[$productId] = $volume;
            }
        }

        return $volumes;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string>   $volumes
     */
    private function mapProduct(array $row, array $volumes): ProductSearchHitView
    {
        $id = (int) $row['id'];

        return new ProductSearchHitView(
            id: $id,
            title: (string) $row['title'],
            slug: (string) $row['slug'],
            categoryTitle: (string) $row['categoryTitle'],
            image: null === $row['image'] || '' === $row['image'] ? null : (string) $row['image'],
            volume: $volumes[$id] ?? null,
            price: $this->priceFormatter->format((int) $row['priceMinorUnits'], (string) $row['currencyCode']),
        );
    }

    private function formatVolume(string $value, ?string $measure): ?string
    {
        $value = trim($value);
        if ('' === $value) {
            return null;
        }

        $measure = null === $measure ? '' : trim($measure);

        return '' === $measure ? $value : $value.' '.$measure;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
