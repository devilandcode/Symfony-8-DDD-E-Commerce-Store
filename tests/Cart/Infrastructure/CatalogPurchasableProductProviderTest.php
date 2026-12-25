<?php

declare(strict_types=1);

namespace App\Tests\Cart\Infrastructure;

use App\Cart\Application\Interface\PurchasableProductProviderInterface;
use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\OldPrice;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Application\TransactionInterface;
use App\Shared\Domain\ValueObject\Slug;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogPurchasableProductProviderTest extends KernelTestCase
{
    private const string SLUG_PREFIX = 'cart-stock-lock-test-';

    private EntityManagerInterface $entityManager;
    private PurchasableProductProviderInterface $products;
    private TransactionInterface $transaction;
    private int $productId;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->products = $container->get(PurchasableProductProviderInterface::class);
        $this->transaction = $container->get(TransactionInterface::class);

        $now = new \DateTime();
        $brand = Brand::create('Cart stock test', new Slug(self::SLUG_PREFIX.'brand'), null, null, null, null, 0, true, $now);
        $category = Category::create('Cart stock test', new Slug(self::SLUG_PREFIX.'category'), null, null, 0, null, null, null, null, 0, true, $now);
        $product = Product::create(
            'Cart stock test product',
            new Slug(self::SLUG_PREFIX.'product'),
            null,
            null,
            new Price(1000, 'USD'),
            new OldPrice(1500),
            new Balance(3),
            $category,
            $brand,
            null,
            null,
            null,
            null,
            0,
            false,
            false,
            true,
            $now,
        );
        $this->entityManager->persist($brand);
        $this->entityManager->persist($category);
        $this->entityManager->persist($product);
        $this->entityManager->flush();
        $this->productId = (int) $product->getId();
        $this->entityManager->clear();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        while ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $connection->executeStatement('DELETE FROM product WHERE slug LIKE ?', [self::SLUG_PREFIX.'%']);
        $connection->executeStatement('DELETE FROM category WHERE slug LIKE ?', [self::SLUG_PREFIX.'%']);
        $connection->executeStatement('DELETE FROM brand WHERE slug LIKE ?', [self::SLUG_PREFIX.'%']);

        parent::tearDown();
    }

    public function testLockExposesCurrentStock(): void
    {
        $product = $this->transaction->run(fn () => $this->products->lock($this->productId));

        self::assertNotNull($product);
        self::assertSame($this->productId, $product->id);
        self::assertTrue($product->isActive);
        self::assertSame(3, $product->availableUnits);
        self::assertTrue($product->canBePurchased());
    }

    public function testTheProductRowStaysLockedUntilTheTransactionEnds(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        $this->products->lock($this->productId);

        $other = $this->secondConnection();
        try {
            $other->beginTransaction();
            $other->executeQuery('SELECT id FROM product WHERE id = ? FOR UPDATE NOWAIT', [$this->productId]);
            self::fail('A second transaction must not be able to lock the product row.');
        } catch (DriverException $exception) {
            self::assertSame('55P03', $exception->getSQLState(), 'PostgreSQL lock_not_available is expected.');
        } finally {
            $other->isTransactionActive() && $other->rollBack();
            $other->close();
            $connection->rollBack();
        }
    }

    public function testLockReturnsNullForAMissingProduct(): void
    {
        $product = $this->transaction->run(fn () => $this->products->lock(999999999));

        self::assertNull($product);
    }

    private function secondConnection(): Connection
    {
        $params = $this->entityManager->getConnection()->getParams();
        unset($params['wrapperClass']);

        return DriverManager::getConnection($params);
    }
}
