<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure\Catalog;

use App\Cart\Application\FrontUseCases\Output\CartProductDTO;
use App\Cart\Application\Interface\CartProductProviderInterface;
use App\Cart\Domain\Entity\Cart;
use App\Cart\Domain\Entity\CartItem;
use App\Catalog\Domain\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;

/**
 * Reads Catalog data for the cart page with one scalar query, so no Catalog entities cross the boundary.
 * The product is joined by id. Inactive products stay in the result so the page can show lines that block checkout.
 */
final readonly class CatalogCartProductProvider implements CartProductProviderInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findInCart(Cart $cart): array
    {
        if (null === $cart->getId()) {
            return [];
        }

        $rows = $this->entityManager->createQueryBuilder()
            ->select(
                'product.id AS id',
                'product.title AS title',
                'brand.title AS brandTitle',
                'product.image AS image',
                'product.price.minorUnits AS priceMinorUnits',
                'product.price.currencyCode AS currencyCode',
                'product.oldPrice.minorUnits AS oldPriceMinorUnits',
                'product.balance.units AS availableUnits',
                'product.isActive AS isActive',
            )
            ->from(CartItem::class, 'item')
            ->innerJoin(Product::class, 'product', Join::WITH, 'product.id = item.productId')
            ->innerJoin('product.brand', 'brand')
            ->where('item.cart = :cart')
            ->setParameter('cart', $cart)
            ->getQuery()
            ->getArrayResult();

        $products = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $products[$id] = new CartProductDTO(
                id: $id,
                title: (string) $row['title'],
                brandTitle: (string) $row['brandTitle'],
                image: null === $row['image'] ? null : (string) $row['image'],
                priceMinorUnits: (int) $row['priceMinorUnits'],
                oldPriceMinorUnits: null === $row['oldPriceMinorUnits'] ? null : (int) $row['oldPriceMinorUnits'],
                currencyCode: (string) $row['currencyCode'],
                availableUnits: (int) $row['availableUnits'],
                isActive: (bool) $row['isActive'],
            );
        }

        return $products;
    }
}
