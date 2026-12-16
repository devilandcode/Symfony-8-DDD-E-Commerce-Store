<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Characteristic;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\ProductSearch\Interface\ProductSearchQueryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProductSearchQueryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ProductSearchQueryInterface $query;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->query = self::getContainer()->get(ProductSearchQueryInterface::class);
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testVisibleProductsMatchTheNameIgnoringCaseAndIncludeVolumeAndPrice(): void
    {
        $now = new \DateTime();
        $category = $this->category('search-perfume', 'Perfume', null, true);
        $brand = $this->brand('search-brand');
        $volume = Characteristic::create('Volume', 'ml', 2, true, $now);
        $weight = Characteristic::create('Weight', 'g', 1, true, $now);
        $this->entityManager->persist($volume);
        $this->entityManager->persist($weight);
        $category->assignCharacteristic($volume, true, false, $now);
        $category->assignCharacteristic($weight, true, false, $now);

        $this->product('BOSS Night', 'search-boss-night', $category, $brand, 9000, 'USD', 0);
        $motion = $this->product('Boss In Motion', 'search-boss-motion', $category, $brand, 14000, 'USD', 1, 'uploads/products/search-test.png');
        $motion->assignCharacteristic($volume, '50');
        $motion->assignCharacteristic($weight, '30');
        $this->product('Clarins Veil', 'search-clarins-veil', $category, $brand, 5000, 'USD', 2);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $hits = $this->query->searchVisibleByName('bOsS', 8);

        self::assertSame(['search-boss-night', 'search-boss-motion'], array_map(static fn ($hit) => $hit->slug, $hits));
        self::assertNull($hits[0]->volume);
        self::assertSame('Perfume', $hits[1]->categoryTitle);
        self::assertSame('Boss In Motion', $hits[1]->title);
        self::assertSame('50 ml', $hits[1]->volume);
        self::assertSame('140.00 USD', $hits[1]->price);
        self::assertSame('uploads/products/search-test.png', $hits[1]->image);
        self::assertSame('90.00 USD', $hits[0]->price);
    }

    public function testInactiveProductsAndCategoriesAreExcluded(): void
    {
        $brand = $this->brand('search-hidden-brand');
        $visible = $this->category('search-visible', 'Visible', null, true);
        $inactiveCategory = $this->category('search-inactive-category', 'Hidden', null, false);
        $inactiveParent = $this->category('search-inactive-parent', 'Parent', null, false);
        $child = $this->category('search-inactive-child', 'Child', $inactiveParent, true);

        $this->product('Shown Boss', 'search-shown-boss', $visible, $brand, 1000, 'USD', 0);
        $this->product('Hidden Boss', 'search-hidden-boss', $visible, $brand, 1000, 'USD', 1, isActive: false);
        $this->product('Secret Boss', 'search-secret-boss', $inactiveCategory, $brand, 1000, 'USD', 0);
        $this->product('Nested Boss', 'search-nested-boss', $child, $brand, 1000, 'USD', 0);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame(
            ['search-shown-boss'],
            array_map(static fn ($hit) => $hit->slug, $this->query->searchVisibleByName('boss', 8)),
        );
    }

    public function testLikeWildcardsAreMatchedLiterallyAndResultsAreLimited(): void
    {
        $category = $this->category('search-wildcard', 'Wildcard', null, true);
        $brand = $this->brand('search-wildcard-brand');
        $this->product('100% Boss', 'search-percent-boss', $category, $brand, 1000, 'USD', 2);
        $this->product('100x Boss', 'search-x-boss', $category, $brand, 1000, 'USD', 1);
        $this->product('100_ Boss', 'search-underscore-boss', $category, $brand, 1000, 'USD', 0);
        $this->product('Limitme Alpha', 'search-limit-a', $category, $brand, 1000, 'USD', 0);
        $this->product('Limitme Beta', 'search-limit-b', $category, $brand, 1000, 'USD', 1);
        $this->product('Limitme Gamma', 'search-limit-c', $category, $brand, 1000, 'USD', 2);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame(
            ['search-percent-boss'],
            array_map(static fn ($hit) => $hit->slug, $this->query->searchVisibleByName('100%', 8)),
        );
        self::assertSame(
            ['search-underscore-boss'],
            array_map(static fn ($hit) => $hit->slug, $this->query->searchVisibleByName('100_', 8)),
        );
        self::assertSame(
            ['search-limit-a', 'search-limit-b'],
            array_map(static fn ($hit) => $hit->slug, $this->query->searchVisibleByName('limitme', 2)),
        );
        self::assertSame([], $this->query->searchVisibleByName("'; DROP TABLE product; --", 8));
    }

    private function category(string $slug, string $title, ?Category $parent, bool $isActive): Category
    {
        $category = Category::create(
            $title,
            new Slug($slug),
            null,
            $parent,
            null === $parent ? 0 : 1,
            null,
            null,
            null,
            null,
            0,
            $isActive,
            new \DateTime(),
        );
        $this->entityManager->persist($category);

        return $category;
    }

    private function brand(string $slug): Brand
    {
        $brand = Brand::create($slug, new Slug($slug), null, null, null, null, 0, true, new \DateTime());
        $this->entityManager->persist($brand);

        return $brand;
    }

    private function product(
        string $title,
        string $slug,
        Category $category,
        Brand $brand,
        int $priceMinorUnits,
        string $currencyCode,
        int $position,
        ?string $image = null,
        bool $isActive = true,
    ): Product {
        $product = Product::create(
            $title,
            new Slug($slug),
            null,
            null,
            new Price($priceMinorUnits, $currencyCode),
            null,
            new Balance(1),
            $category,
            $brand,
            $image,
            null,
            null,
            null,
            $position,
            false,
            false,
            $isActive,
            new \DateTime(),
        );
        $this->entityManager->persist($product);

        return $product;
    }
}
