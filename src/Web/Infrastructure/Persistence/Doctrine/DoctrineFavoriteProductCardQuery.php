<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Persistence\Doctrine;

use App\Catalog\Domain\Entity\Product;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use App\Web\Application\FavoritePage\Interface\FavoriteProductCardQueryInterface;
use App\Web\Infrastructure\Money\PriceFormatter;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Loads the same product-card fields the catalog grid uses.
 * Visibility matches the catalog listing: the product and its category are active,
 * and a parent category, when present, is active too.
 */
final readonly class DoctrineFavoriteProductCardQuery implements FavoriteProductCardQueryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PriceFormatter $priceFormatter,
    ) {
    }

    public function findVisibleByIds(array $productIds): array
    {
        if ([] === $productIds) {
            return [];
        }

        $rows = $this->entityManager->createQueryBuilder()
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
            ->from(Product::class, 'product')
            ->join('product.brand', 'brand')
            ->join('product.category', 'category')
            ->leftJoin('category.parent', 'categoryParent')
            ->where('product.id IN (:productIds)')
            ->andWhere('product.isActive = true')
            ->andWhere('category.is_active = true')
            ->andWhere('(categoryParent.id IS NULL OR categoryParent.is_active = true)')
            ->setParameter('productIds', $productIds)
            ->getQuery()
            ->getArrayResult();

        $cards = [];
        foreach ($rows as $row) {
            $card = $this->mapProduct($row);
            $cards[$card->id] = $card;
        }

        return $cards;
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
