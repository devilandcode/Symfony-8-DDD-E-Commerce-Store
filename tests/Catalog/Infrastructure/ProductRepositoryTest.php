<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Infrastructure;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProductRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ProductRepositoryInterface $repository;
    private Brand $brand;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = self::getContainer()->get(ProductRepositoryInterface::class);
        $this->entityManager->getConnection()->beginTransaction();

        $this->brand = Brand::create('Test brand', new Slug('repository-test-brand'), null, null, null, null, 0, true, new \DateTime());
        $this->entityManager->persist($this->brand);
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testSiblingCategoriesProvideTheRelatedProducts(): void
    {
        $parent = $this->category('repository-test-parent', null, true);
        $own = $this->category('repository-test-own', $parent, true);
        $sibling = $this->category('repository-test-sibling', $parent, true);
        $otherSibling = $this->category('repository-test-other-sibling', $parent, true);
        $inactiveSibling = $this->category('repository-test-inactive-sibling', $parent, false);
        $unrelated = $this->category('repository-test-unrelated', $this->category('repository-test-other-parent', null, true), true);

        $this->product('repository-test-current', $own);
        $this->product('repository-test-own-other', $own);
        $this->product('repository-test-parent-direct', $parent);
        $this->product('repository-test-sibling-b', $sibling, title: 'B');
        $this->product('repository-test-sibling-a', $otherSibling, title: 'A');
        $this->product('repository-test-sibling-first', $sibling, title: 'Z', position: -1);
        $this->product('repository-test-sibling-inactive-product', $sibling, isActive: false);
        $this->product('repository-test-inactive-sibling', $inactiveSibling);
        $this->product('repository-test-unrelated', $unrelated);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $products = $this->repository->findVisibleInSiblingCategories((int) $parent->getId(), (int) $own->getId(), 10);

        self::assertSame(
            ['repository-test-sibling-first', 'repository-test-sibling-a', 'repository-test-sibling-b'],
            $this->slugs($products),
        );
        self::assertSame(
            ['repository-test-sibling-first'],
            $this->slugs($this->repository->findVisibleInSiblingCategories((int) $parent->getId(), (int) $own->getId(), 1)),
        );
    }

    public function testSiblingsOfAnInactiveParentAreNotRelated(): void
    {
        $parent = $this->category('repository-test-parent', null, false);
        $own = $this->category('repository-test-own', $parent, true);
        $sibling = $this->category('repository-test-sibling', $parent, true);
        $this->product('repository-test-sibling', $sibling);
        $this->entityManager->flush();

        self::assertSame([], $this->repository->findVisibleInSiblingCategories((int) $parent->getId(), (int) $own->getId(), 10));
    }

    public function testTheOwnCategoryFallbackExcludesTheCurrentProduct(): void
    {
        $topLevel = $this->category('repository-test-top-level', null, true);
        $current = $this->product('repository-test-current', $topLevel);
        $this->product('repository-test-other', $topLevel);
        $this->entityManager->flush();

        self::assertSame(
            ['repository-test-other'],
            $this->slugs($this->repository->findVisibleInCategory((int) $topLevel->getId(), (int) $current->getId(), 10)),
        );
    }

    private function category(string $slug, ?Category $parent, bool $isActive): Category
    {
        $category = Category::create(
            $slug,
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

    private function product(
        string $slug,
        Category $category,
        string $title = 'Product',
        int $position = 0,
        bool $isActive = true,
    ): Product {
        $product = Product::create(
            $title,
            new Slug($slug),
            null,
            null,
            new Price(1000, 'USD'),
            null,
            new Balance(1),
            $category,
            $this->brand,
            null,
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

    /**
     * @param list<Product> $products
     *
     * @return list<string>
     */
    private function slugs(array $products): array
    {
        return array_map(static fn (Product $product): string => $product->getSlug()->toString(), $products);
    }
}
