<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Application;

use App\Catalog\Application\Product\FrontUseCases\Exception\ProductNotFoundException;
use App\Catalog\Application\Product\FrontUseCases\FindBySlug\FindProductBySlugHandler;
use App\Catalog\Application\Product\FrontUseCases\Input\ListRelatedProductsDTO;
use App\Catalog\Application\Product\FrontUseCases\ListRelated\ListRelatedProductsHandler;
use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Characteristic;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\OldPrice;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use PHPUnit\Framework\TestCase;

final class ProductFrontUseCasesTest extends TestCase
{
    public function testFindBySlugReturnsTheStorefrontView(): void
    {
        $now = new \DateTime();
        $parent = Category::create('Perfumery', new Slug('perfumery'), null, null, 0, null, null, null, null, 0, true, $now);
        $category = Category::create('Perfume', new Slug('perfume'), null, $parent, 1, null, null, null, null, 0, true, $now);
        $volume = Characteristic::create('Volume', 'ml', 2, true, $now);
        $color = Characteristic::create('Color', null, 1, true, $now);
        $category->assignCharacteristic($volume, true, false, $now);
        $category->assignCharacteristic($color, true, false, $now);

        $product = $this->product(
            $category,
            image: 'uploads/products/main.jpg',
            additionalImages: ['uploads/products/side.jpg', 'uploads/products/main.jpg', ''],
            oldPrice: new OldPrice(13000),
        );
        $product->assignCharacteristic($volume, '50');
        $product->assignCharacteristic($color, 'Red');

        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('findBySlug')
            ->with(self::callback(static fn (Slug $slug): bool => 'burberry' === $slug->toString()))
            ->willReturn($product);

        $view = (new FindProductBySlugHandler($repository))(new Slug('burberry'));

        self::assertSame('Burberry In Motion', $view->title);
        self::assertSame('burberry', $view->slug);
        self::assertSame('Burberry', $view->brandTitle);
        self::assertSame(12000, $view->priceMinorUnits);
        self::assertSame(13000, $view->oldPriceMinorUnits);
        self::assertSame('USD', $view->currencyCode);
        self::assertSame(7, $view->discountPercent());
        self::assertTrue($view->isInStock());
        self::assertSame(['uploads/products/main.jpg', 'uploads/products/side.jpg'], $view->images);
        self::assertSame('Perfume', $view->category->title);
        self::assertSame('perfume', $view->category->slug);
        self::assertSame('perfumery', $view->category->parentSlug);
        self::assertSame('Perfumery', $view->category->parentTitle);
        self::assertSame(['Color', 'Volume'], array_map(static fn ($c): string => $c->title, $view->characteristics));
        self::assertSame('ml', $view->characteristics[1]->measure);
        self::assertSame('50', $view->characteristics[1]->value);
    }

    public function testFindBySlugHidesCharacteristicsNoLongerActiveForTheCategory(): void
    {
        $now = new \DateTime();
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, true, $now);
        $volume = Characteristic::create('Volume', 'ml', 1, true, $now);
        $category->assignCharacteristic($volume, true, false, $now);
        $product = $this->product($category);
        $product->assignCharacteristic($volume, '50');
        $category->assignCharacteristic($volume, false, false, $now);

        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn($product);

        $view = (new FindProductBySlugHandler($repository))(new Slug('burberry'));

        self::assertSame([], $view->characteristics);
        self::assertNull($view->discountPercent());
        self::assertSame([], $view->images);
    }

    public function testFindBySlugRejectsAMissingProduct(): void
    {
        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn(null);

        $this->expectException(ProductNotFoundException::class);

        (new FindProductBySlugHandler($repository))(new Slug('missing'));
    }

    public function testFindBySlugRejectsAnInactiveProduct(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn($this->product($category, isActive: false));

        $this->expectException(ProductNotFoundException::class);

        (new FindProductBySlugHandler($repository))(new Slug('burberry'));
    }

    public function testFindBySlugRejectsAProductInAnInactiveCategory(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, false, new \DateTime());
        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn($this->product($category));

        $this->expectException(ProductNotFoundException::class);

        (new FindProductBySlugHandler($repository))(new Slug('burberry'));
    }

    public function testFindBySlugRejectsAProductWhoseParentCategoryIsInactive(): void
    {
        $now = new \DateTime();
        $parent = Category::create('Perfumery', new Slug('perfumery'), null, null, 0, null, null, null, null, 0, false, $now);
        $category = Category::create('Perfume', new Slug('perfume'), null, $parent, 1, null, null, null, null, 0, true, $now);
        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn($this->product($category));

        $this->expectException(ProductNotFoundException::class);

        (new FindProductBySlugHandler($repository))(new Slug('burberry'));
    }

    public function testListRelatedFillsTheSameCategoryThenSiblingsThenTheParent(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $sameCategory = $this->product($category, image: 'uploads/products/main.jpg', oldPrice: new OldPrice(13000), slug: 'same');
        $sibling = $this->product($category, slug: 'sibling');
        $parentProduct = $this->product($category, slug: 'parent-product');

        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::exactly(2))
            ->method('findVisibleInCategory')
            ->willReturnCallback(function (int $categoryId, int $excludedProductId, int $limit) use ($sameCategory, $parentProduct): array {
                self::assertSame(2, $excludedProductId);
                if (5 === $categoryId) {
                    self::assertSame(4, $limit);

                    return [$sameCategory];
                }

                self::assertSame(1, $categoryId);
                self::assertSame(2, $limit);

                return [$parentProduct];
            });
        $repository->expects(self::once())
            ->method('findVisibleInSiblingCategories')
            ->with(1, 5, 3)
            ->willReturn([$sibling]);

        $cards = (new ListRelatedProductsHandler($repository))(
            new ListRelatedProductsDTO(productId: 2, categoryId: 5, parentCategoryId: 1, limit: 4),
        );

        self::assertSame(['same', 'sibling', 'parent-product'], array_map(static fn ($card): string => $card->slug, $cards));
        self::assertSame('Burberry', $cards[0]->brandTitle);
        self::assertSame('uploads/products/main.jpg', $cards[0]->image);
        self::assertSame(12000, $cards[0]->priceMinorUnits);
        self::assertSame(13000, $cards[0]->oldPriceMinorUnits);
        self::assertSame('USD', $cards[0]->currencyCode);
        self::assertTrue($cards[0]->isNew);
    }

    public function testListRelatedStopsOnceTheSameCategoryFillsTheLimit(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('findVisibleInCategory')
            ->with(5, 2, 2)
            ->willReturn([
                $this->product($category, slug: 'first'),
                $this->product($category, slug: 'second'),
            ]);
        $repository->expects(self::never())->method('findVisibleInSiblingCategories');

        $cards = (new ListRelatedProductsHandler($repository))(
            new ListRelatedProductsDTO(productId: 2, categoryId: 5, parentCategoryId: 1, limit: 2),
        );

        self::assertSame(['first', 'second'], array_map(static fn ($card): string => $card->slug, $cards));
    }

    public function testListRelatedStopsAfterSiblingCategoriesFillTheLimit(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('findVisibleInCategory')
            ->with(5, 2, 2)
            ->willReturn([$this->product($category, slug: 'same')]);
        $repository->expects(self::once())
            ->method('findVisibleInSiblingCategories')
            ->with(1, 5, 1)
            ->willReturn([$this->product($category, slug: 'sibling')]);

        $cards = (new ListRelatedProductsHandler($repository))(
            new ListRelatedProductsDTO(productId: 2, categoryId: 5, parentCategoryId: 1, limit: 2),
        );

        self::assertSame(['same', 'sibling'], array_map(static fn ($card): string => $card->slug, $cards));
    }

    public function testListRelatedOfATopLevelCategoryStaysInThatCategory(): void
    {
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::never())->method('findVisibleInSiblingCategories');
        $repository->expects(self::once())
            ->method('findVisibleInCategory')
            ->with(5, 2, 4)
            ->willReturn([]);

        self::assertSame([], (new ListRelatedProductsHandler($repository))(
            new ListRelatedProductsDTO(productId: 2, categoryId: 5, parentCategoryId: null, limit: 4),
        ));
    }

    public function testListRelatedWithAZeroLimitSkipsTheRepository(): void
    {
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::never())->method('findVisibleInCategory');
        $repository->expects(self::never())->method('findVisibleInSiblingCategories');

        self::assertSame([], (new ListRelatedProductsHandler($repository))(new ListRelatedProductsDTO(1, 5, 1, 0)));
    }

    public function testListRelatedRejectsANegativeLimit(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ListRelatedProductsDTO(1, 1, null, -1);
    }

    /** @param list<string>|null $additionalImages */
    private function product(
        Category $category,
        ?string $image = null,
        ?array $additionalImages = null,
        ?OldPrice $oldPrice = null,
        bool $isActive = true,
        string $slug = 'burberry',
    ): Product {
        $now = new \DateTime();

        return Product::create(
            'Burberry In Motion',
            new Slug($slug),
            null,
            null,
            new Price(12000, 'USD'),
            $oldPrice,
            new Balance(5),
            $category,
            Brand::create('Burberry', new Slug('burberry'), null, null, null, null, 0, true, $now),
            $image,
            $additionalImages,
            null,
            null,
            0,
            true,
            false,
            $isActive,
            $now,
        );
    }
}
