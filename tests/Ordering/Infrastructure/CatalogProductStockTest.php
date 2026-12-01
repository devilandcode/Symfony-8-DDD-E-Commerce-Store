<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Infrastructure;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\OldPrice;
use App\Catalog\Domain\ValueObject\Price;
use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Shared\Application\TransactionInterface;
use App\Shared\Domain\ValueObject\Slug;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs against the real test database. The fixture rows are committed (a second connection must see them to prove
 * the row lock) and removed again in tearDown.
 */
final class CatalogProductStockTest extends KernelTestCase
{
    private const string SLUG_PREFIX = 'stock-lock-test-';

    private EntityManagerInterface $entityManager;
    private CatalogStockInterface $stock;
    private TransactionInterface $transaction;
    private int $productId;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->stock = $container->get(CatalogStockInterface::class);
        $this->transaction = $container->get(TransactionInterface::class);

        $now = new \DateTime();
        $brand = Brand::create('Stock test', new Slug(self::SLUG_PREFIX.'brand'), null, null, null, null, 0, true, $now);
        $category = Category::create('Stock test', new Slug(self::SLUG_PREFIX.'category'), null, null, 0, null, null, null, null, 0, true, $now);
        $product = Product::create(
            'Stock test product',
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

    public function testLockedProductsExposeCurrentPriceAndStock(): void
    {
        $products = $this->transaction->run(fn (): array => $this->stock->lockForOrder([$this->productId, $this->productId, 999999999]));

        self::assertSame([$this->productId], array_keys($products));
        $product = $products[$this->productId];
        self::assertSame(1000, $product->priceMinorUnits);
        self::assertSame(1500, $product->oldPriceMinorUnits);
        self::assertSame('USD', $product->currencyCode);
        self::assertSame(3, $product->availableUnits);
        self::assertTrue($product->isActive);
    }

    public function testTheProductRowStaysLockedUntilTheTransactionEnds(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        $this->stock->lockForOrder([$this->productId]);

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

    public function testStockIsWithdrawnAndRestockedInsideTheTransaction(): void
    {
        $this->transaction->run(function (): void {
            $this->stock->lockForOrder([$this->productId]);
            $this->stock->withdraw($this->productId, 3);
        });
        self::assertSame(0, $this->storedBalance());

        $this->transaction->run(function (): void {
            $this->stock->lockForOrder([$this->productId]);
            $this->stock->restock($this->productId, 2);
        });
        self::assertSame(2, $this->storedBalance());
    }

    public function testAFailedOperationRollsBackTheStockAndKeepsTheEntityManagerUsable(): void
    {
        try {
            $this->transaction->run(function (): void {
                $this->stock->lockForOrder([$this->productId]);
                $this->stock->withdraw($this->productId, 2);
                $this->stock->withdraw($this->productId, 2);
            });
            self::fail('The second withdrawal exceeds the stock.');
        } catch (InsufficientStockException $exception) {
            self::assertStringContainsString('Stock test product', $exception->getMessage());
        }

        self::assertTrue($this->entityManager->isOpen());
        self::assertSame(3, $this->storedBalance());
    }

    private function storedBalance(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne('SELECT balance FROM product WHERE id = ?', [$this->productId]);
    }

    private function secondConnection(): Connection
    {
        $params = $this->entityManager->getConnection()->getParams();
        unset($params['wrapperClass']);

        return DriverManager::getConnection($params);
    }
}
