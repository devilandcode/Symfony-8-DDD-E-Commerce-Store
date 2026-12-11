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
use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use App\Web\Application\CatalogPage\Input\PageNumber;
use App\Web\Application\CatalogPage\Interface\CatalogPageQueryInterface;
use App\Web\Application\CatalogPage\Output\CatalogBrandView;
use App\Web\Application\CatalogPage\Output\CatalogCharacteristicFilterView;
use App\Web\Application\CatalogPage\Output\CatalogProductPage;
use App\Web\Application\CatalogPage\Output\CatalogProductView;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CatalogPageQueryFilterScopeTest extends KernelTestCase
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

    public function testParentCategoryExposesDescendantBrandsAndCharacteristics(): void
    {
        $parent = $this->category('scope-filter-parent', null);
        $perfume = $this->category('scope-filter-perfume', $parent);
        $toilette = $this->category('scope-filter-toilette', $parent);
        $boss = $this->brand('Scope Boss');
        $gucci = $this->brand('Scope Gucci');
        $family = $this->characteristic('Scope family', null, 10);
        $season = $this->characteristic('Scope season', null, 20);
        $hidden = $this->characteristic('Scope hidden', null, 30);
        $perfume->assignCharacteristic($family, true, true, new \DateTime());
        $perfume->assignCharacteristic($hidden, true, false, new \DateTime());
        $toilette->assignCharacteristic($season, true, true, new \DateTime());
        $this->product('scope-filter-floral', $perfume, $boss, 1000, $family, 'Floral');
        $this->product('scope-filter-woody', $perfume, $boss, 9000, $family, 'Woody');
        $this->product('scope-filter-summer', $toilette, $gucci, 5000, $season, 'Summer');
        $this->entityManager->flush();

        $query = self::getContainer()->get(CatalogPageQueryInterface::class);

        self::assertSame(['Scope Boss', 'Scope Gucci'], $this->titles($query->findActiveBrands('scope-filter-parent')));
        self::assertSame(['Scope Boss'], $this->titles($query->findActiveBrands('scope-filter-perfume')));
        self::assertSame(['Scope Gucci'], $this->titles($query->findActiveBrands('scope-filter-toilette')));
        self::assertSame(
            ['Scope family', 'Scope season'],
            $this->characteristicTitles($query->findFilterableCharacteristics('scope-filter-parent')),
        );
        self::assertSame(
            ['Scope family'],
            $this->characteristicTitles($query->findFilterableCharacteristics('scope-filter-perfume')),
        );
        self::assertSame(
            ['Scope season'],
            $this->characteristicTitles($query->findFilterableCharacteristics('scope-filter-toilette')),
        );
        self::assertNotContains(
            'Scope hidden',
            $this->characteristicTitles($query->findFilterableCharacteristics('scope-filter-parent')),
        );
    }

    public function testPriceRangeFiltersProductsInMinorUnits(): void
    {
        $parent = $this->category('scope-price-parent', null);
        $child = $this->category('scope-price-child', $parent);
        $other = $this->category('scope-price-other', null);
        $brand = $this->brand('Scope Price');
        $this->product('scope-price-low', $child, $brand, 1000);
        $this->product('scope-price-mid', $child, $brand, 5000);
        $this->product('scope-price-high', $child, $brand, 9000);
        $this->product('scope-price-other', $other, $brand, 5000);
        $this->product('scope-price-inactive', $child, $brand, 100, isActive: false);
        $this->entityManager->flush();

        $query = self::getContainer()->get(CatalogPageQueryInterface::class);
        $bounds = $query->findPriceBounds('scope-price-parent');

        self::assertNotNull($bounds);
        self::assertSame(1000, $bounds->minimumMinorUnits);
        self::assertSame(9000, $bounds->maximumMinorUnits);
        self::assertSame(
            ['scope-price-mid'],
            $this->productSlugs($query->findProducts(
                'scope-price-parent',
                new CatalogPageFilters(minimumPriceMinor: 2000, maximumPriceMinor: 6000),
                new PageNumber(1),
                20,
            )),
        );
        self::assertSame(
            ['scope-price-high'],
            $this->productSlugs($query->findProducts(
                'scope-price-child',
                new CatalogPageFilters(minimumPriceMinor: 9000),
                new PageNumber(1),
                20,
            )),
        );
    }

    public function testCharacteristicFilterStillMatchesProductValues(): void
    {
        $category = $this->category('scope-char-child', null);
        $brand = $this->brand('Scope Char');
        $family = $this->characteristic('Scope char family', null, 1);
        $category->assignCharacteristic($family, true, true, new \DateTime());
        $this->product('scope-char-floral', $category, $brand, 3000, $family, 'Floral');
        $this->product('scope-char-woody', $category, $brand, 4000, $family, 'Woody');
        $this->entityManager->flush();

        $familyId = $family->getId();
        self::assertNotNull($familyId);

        $query = self::getContainer()->get(CatalogPageQueryInterface::class);
        $filters = $query->findFilterableCharacteristics('scope-char-child');

        self::assertSame(['Floral', 'Woody'], $filters[0]->values);
        self::assertSame(
            ['scope-char-floral'],
            $this->productSlugs($query->findProducts(
                'scope-char-child',
                new CatalogPageFilters(characteristicValues: [$familyId => ['Floral']]),
                new PageNumber(1),
                20,
            )),
        );
    }

    /** @param list<CatalogBrandView> $brands */
    private function titles(array $brands): array
    {
        $titles = array_map(static fn (CatalogBrandView $brand): string => $brand->title, $brands);
        $titles = array_values(array_filter(
            $titles,
            static fn (string $title): bool => str_starts_with($title, 'Scope '),
        ));
        sort($titles);

        return $titles;
    }

    /** @param list<CatalogCharacteristicFilterView> $characteristics */
    private function characteristicTitles(array $characteristics): array
    {
        $titles = array_map(
            static fn (CatalogCharacteristicFilterView $characteristic): string => $characteristic->title,
            $characteristics,
        );
        $titles = array_values(array_filter(
            $titles,
            static fn (string $title): bool => str_starts_with($title, 'Scope '),
        ));

        return $titles;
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

    private function category(string $slug, ?Category $parent): Category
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
            true,
            new \DateTime(),
        );
        $this->entityManager->persist($category);

        return $category;
    }

    private function characteristic(string $title, ?string $measure, int $position): Characteristic
    {
        $characteristic = Characteristic::create($title, $measure, $position, true, new \DateTime());
        $this->entityManager->persist($characteristic);

        return $characteristic;
    }

    private function product(
        string $slug,
        Category $category,
        Brand $brand,
        int $priceMinor,
        ?Characteristic $characteristic = null,
        ?string $value = null,
        bool $isActive = true,
    ): void {
        $product = Product::create(
            'Product',
            new Slug($slug),
            null,
            null,
            new Price($priceMinor, 'USD'),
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
        );
        if (null !== $characteristic && null !== $value) {
            $product->assignCharacteristic($characteristic, $value);
        }
        $this->entityManager->persist($product);
    }
}
