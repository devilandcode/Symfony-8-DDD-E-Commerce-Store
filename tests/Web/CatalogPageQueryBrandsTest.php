<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\CatalogPage\Interface\CatalogPageQueryInterface;
use App\Web\Application\CatalogPage\Output\CatalogBrandView;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogPageQueryBrandsTest extends KernelTestCase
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

    public function testBrandsWithOnlyInvisibleProductsAreNotOffered(): void
    {
        $activeParent = $this->category('brands-test-active-parent', null, true);
        $inactiveParent = $this->category('brands-test-inactive-parent', null, false);
        $visible = $this->category('brands-test-visible', $activeParent, true);
        $inactive = $this->category('brands-test-inactive', $activeParent, false);
        $underInactiveParent = $this->category('brands-test-under-inactive-parent', $inactiveParent, true);

        $this->product('brands-test-visible', $visible, $this->brand('Visible brand'));
        $this->product('brands-test-inactive-category', $inactive, $this->brand('Inactive category brand'));
        $this->product('brands-test-inactive-parent', $underInactiveParent, $this->brand('Inactive parent brand'));
        $this->product('brands-test-inactive-product', $visible, $this->brand('Inactive product brand'), isActive: false);
        $this->entityManager->flush();

        $query = self::getContainer()->get(CatalogPageQueryInterface::class);

        self::assertSame(['Visible brand'], $this->testBrandTitles($query->findActiveBrands(null)));
        self::assertSame(['Visible brand'], $this->testBrandTitles($query->findActiveBrands('brands-test-visible')));
        self::assertSame(['Visible brand'], $this->testBrandTitles($query->findActiveBrands('brands-test-active-parent')));
        self::assertSame([], $this->testBrandTitles($query->findActiveBrands('brands-test-inactive')));
    }

    /**
     * @param list<CatalogBrandView> $brands
     *
     * @return list<string>
     */
    private function testBrandTitles(array $brands): array
    {
        $titles = array_map(static fn (CatalogBrandView $brand): string => $brand->title, $brands);

        return array_values(array_filter(
            $titles,
            static fn (string $title): bool => in_array($title, ['Visible brand', 'Inactive category brand', 'Inactive parent brand', 'Inactive product brand'], true),
        ));
    }

    private function brand(string $title): Brand
    {
        $brand = Brand::create($title, new Slug($title), null, null, null, null, 0, true, new \DateTime());
        $this->entityManager->persist($brand);

        return $brand;
    }

    private function category(string $slug, ?Category $parent, bool $isActive): Category
    {
        $category = Category::create($slug, new Slug($slug), null, $parent, null === $parent ? 0 : 1, null, null, null, null, 0, $isActive, new \DateTime());
        $this->entityManager->persist($category);

        return $category;
    }

    private function product(string $slug, Category $category, Brand $brand, bool $isActive = true): void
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
            $isActive,
            new \DateTime(),
        ));
    }
}
