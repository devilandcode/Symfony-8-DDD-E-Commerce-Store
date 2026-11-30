<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Application\Product\FrontUseCases\Exception\ProductNotFoundException;
use App\Catalog\Application\Product\FrontUseCases\FindBySlug\FindProductBySlugHandler;
use App\Catalog\Application\Product\FrontUseCases\ListRelated\ListRelatedProductsHandler;
use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContentSettings;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\ProductPage\Handler\GetProductPageHandler;
use PHPUnit\Framework\TestCase;

final class GetProductPageHandlerTest extends TestCase
{
    public function testItComposesTheProductAndRelatedProductsOfTheSiblingCategories(): void
    {
        $now = new \DateTime();
        $parent = Category::create('Perfumery', new Slug('perfumery'), null, null, 0, null, null, null, null, 0, true, $now);
        $category = Category::create('Perfume', new Slug('perfume'), null, $parent, 1, null, null, null, null, 0, true, $now);
        $sibling = Category::create('Eau de parfum', new Slug('eau-de-parfum'), null, $parent, 1, null, null, null, null, 0, true, $now);
        (new \ReflectionProperty(Category::class, 'id'))->setValue($parent, 1);
        (new \ReflectionProperty(Category::class, 'id'))->setValue($category, 5);
        $product = $this->product($category, 'boss', 'Boss In Motion');
        (new \ReflectionProperty(Product::class, 'id'))->setValue($product, 9);
        $related = $this->product($sibling, 'gucci', 'Gucci In Motion');

        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('findBySlug')
            ->with(self::callback(static fn (Slug $slug): bool => 'boss' === $slug->toString()))
            ->willReturn($product);
        $repository->expects(self::once())
            ->method('findVisibleInSiblingCategories')
            ->with(1, 5, 4)
            ->willReturn([$related]);

        $page = $this->handler($repository)('boss');

        self::assertSame('Boss In Motion', $page->product->title);
        self::assertSame('Perfume', $page->product->category->title);
        self::assertCount(1, $page->relatedProducts);
        self::assertSame('gucci', $page->relatedProducts[0]->slug);
    }

    public function testAMissingProductStopsBeforeLoadingRelatedProducts(): void
    {
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn(null);
        $repository->expects(self::never())->method('findVisibleInCategory');
        $repository->expects(self::never())->method('findVisibleInSiblingCategories');

        $this->expectException(ProductNotFoundException::class);

        $this->handler($repository)('missing');
    }

    public function testAProductInAnInactiveCategoryIsNotFound(): void
    {
        $category = Category::create('Perfume', new Slug('perfume'), null, null, 0, null, null, null, null, 0, false, new \DateTime());
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn($this->product($category, 'boss', 'Boss In Motion'));
        $repository->expects(self::never())->method('findVisibleInCategory');
        $repository->expects(self::never())->method('findVisibleInSiblingCategories');

        $this->expectException(ProductNotFoundException::class);

        $this->handler($repository)('boss');
    }

    public function testAnUnparseableSlugIsReportedAsANotFoundProduct(): void
    {
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects(self::never())->method('findBySlug');

        $this->expectException(ProductNotFoundException::class);

        $this->handler($repository)('---');
    }

    private function handler(ProductRepositoryInterface $repository): GetProductPageHandler
    {
        $settingsRepository = $this->createStub(SettingSectionRepositoryInterface::class);
        $settingsRepository->method('findByKey')
            ->willReturn(new SettingSection(new ContentSettings(productsCount: '4')));

        return new GetProductPageHandler(
            new FindProductBySlugHandler($repository),
            new ListRelatedProductsHandler($repository),
            new ListContentSettingHandler($settingsRepository),
        );
    }

    private function product(Category $category, string $slug, string $title): Product
    {
        $now = new \DateTime();

        return Product::create(
            $title,
            new Slug($slug),
            null,
            null,
            new Price(14000, 'USD'),
            null,
            new Balance(3),
            $category,
            Brand::create('Brand', new Slug('brand'), null, null, null, null, 0, true, $now),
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
    }
}
