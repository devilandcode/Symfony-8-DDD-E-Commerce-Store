<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Interface\CatalogPageQueryInterface;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogPageQueryListingTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testParentListingIncludesDescendantProductsAndALeafStaysScoped(): void
    {
        $parent = $this->category('listing-parent', null, true);
        $child = $this->category('listing-child', $parent, true);
        $nested = $this->category('listing-nested', $parent, true);
        $grandchild = $this->category('listing-grandchild', $nested, true);
        $leaf = $this->category('listing-leaf', $parent, true);
        $inactiveChild = $this->category('listing-inactive-child', $parent, false);
        $unrelated = $this->category('listing-unrelated', null, true);

        $brand = $this->brand('Listing scope brand');
        $this->product('listing-parent-product', $parent, $brand);
        $this->product('listing-child-product', $child, $brand);
        $this->product('listing-grandchild-product', $grandchild, $brand);
        $this->product('listing-leaf-product', $leaf, $brand);
        $this->product('listing-inactive-child-product', $inactiveChild, $brand);
        $this->product('listing-unrelated-product', $unrelated, $brand);
        $this->entityManager->flush();

        $brandId = $brand->getId();
        self::assertNotNull($brandId);

        $query = self::getContainer()->get(CatalogPageQueryInterface::class);
        $filters = new CatalogPageFilters(brandIds: [$brandId]);

        self::assertSame(
            ['listing-child-product', 'listing-grandchild-product', 'listing-leaf-product', 'listing-parent-product'],
            $this->productSlugs($query->findProducts('listing-parent', $filters, new PageNumber(1), 20)),
        );
        self::assertSame(
            ['listing-child-product'],
            $this->productSlugs($query->findProducts('listing-child', $filters, new PageNumber(1), 20)),
        );
        self::assertSame(
            ['listing-grandchild-product'],
            $this->productSlugs($query->findProducts('listing-nested', $filters, new PageNumber(1), 20)),
        );
        self::assertSame(
            ['listing-leaf-product'],
            $this->productSlugs($query->findProducts('listing-leaf', $filters, new PageNumber(1), 20)),
        );
        self::assertSame(
            ['listing-unrelated-product'],
            $this->productSlugs($query->findProducts('listing-unrelated', $filters, new PageNumber(1), 20)),
        );
    }

    /** @return list<string> */
    private function productSlugs(CatalogProductPage $page): array
    {
        $slugs = array_map(static fn (CatalogProductView $product): string => $product->slug, $page->products);
        sort($slugs);

        return $slugs;
    }

    private function brand(string $title): Brand
    {
        $brand = Brand::create($title, new Slug($title), null, null, null, null, 0, true, new \DateTime());
        $this->entityManager->persist($brand);

        return $brand;
    }

    private function category(string $slug, ?Category $parent, bool $isActive): Category
    {
        $category = Category::create(
            $slug,
            new Slug($slug),
            null,
            $parent,
            null === $parent ? 0 : $parent->getLevel() + 1,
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

    private function product(string $slug, Category $category, Brand $brand): void
    {
        $this->entityManager->persist(Product::create(
            'Product',
            new Slug($slug),
            null,
            null,
            new Price(1000, 'USD'),
            null,
            new Balance(1),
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
            new \DateTime(),
        ));
    }
}
