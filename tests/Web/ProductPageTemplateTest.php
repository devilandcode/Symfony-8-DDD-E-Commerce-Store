<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCardDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCategoryDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductCharacteristicDTO;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductDTO;
use App\Web\Application\ProductPage\Output\ViewProductPageDTO;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class ProductPageTemplateTest extends KernelTestCase
{
    public function testItRendersTheProductDetailsAndAddToCartControls(): void
    {
        $html = $this->render(new ViewProductPageDTO(
            product: $this->product(availableUnits: 5, description: "Fresh notes\nWoody base"),
            relatedProducts: [
                new ViewProductCardDTO(7, 'Gucci In Motion', 'gucci-in-motion', 'Gucci', null, 15000, 16000, 'USD', true, false),
            ],
        ));

        self::assertStringContainsString('href="http://localhost/catalog/perfumery" class="__link" itemprop="item"', $html);
        self::assertStringContainsString('href="http://localhost/catalog/perfumery/perfume" class="__link" itemprop="item"', $html);
        self::assertStringContainsString('<span class="page-name" itemprop="name">Burberry In Motion</span>', $html);
        self::assertStringContainsString('itemtype="https://schema.org/BreadcrumbList"', $html);
        self::assertStringContainsString('data-id="product-page-pagetitle">Burberry In Motion EDT</div>', $html);
        self::assertStringContainsString('data-id="product-page-product-type">Perfume</div>', $html);
        self::assertStringContainsString('Бренд: <span class="color-gray">Burberry</span>', $html);
        self::assertStringContainsString('Volume: <span class="color-gray">50 ml</span>', $html);
        self::assertStringContainsString('<div class="price _h2 static bold">120.00 USD</div>', $html);
        self::assertStringContainsString('130.00 USD', $html);
        self::assertStringContainsString('7%', $html);
        self::assertStringContainsString('NEW', $html);
        self::assertStringNotContainsString('ХИТ', $html);
        self::assertStringContainsString('Fresh notes<br />', $html);
        self::assertStringContainsString('class="button block _js-preview-add-to-cart" data-product-id="3"', $html);
        self::assertStringContainsString('data-product-id="3" data-max="5"', $html);
        self::assertStringContainsString('наши рекомендации', $html);
        self::assertStringContainsString('href="/product/gucci-in-motion"', $html);
        self::assertStringContainsString('150.00 USD', $html);
        self::assertStringNotContainsString('TRAVEL', $html);
        self::assertStringNotContainsString('place-hold.it', $html);
    }

    public function testAnOutOfStockProductCannotBeAddedAndHidesEmptySections(): void
    {
        $html = $this->render(new ViewProductPageDTO(
            product: $this->product(availableUnits: 0, description: null, characteristics: []),
            relatedProducts: [],
        ));

        self::assertStringContainsString('<button type="button" class="button block" disabled>НЕТ В НАЛИЧИИ</button>', $html);
        self::assertStringContainsString('Наличие: <span class="color-gray">Нет в наличии</span>', $html);
        self::assertStringNotContainsString('_js-preview-add-to-cart', $html);
        self::assertStringNotContainsString('_js-pcscontrolls', $html);
        self::assertStringNotContainsString('_js-switchible-tabs', $html);
        self::assertStringNotContainsString('наши рекомендации', $html);
    }

    /** @param list<ViewProductCharacteristicDTO>|null $characteristics */
    private function product(int $availableUnits, ?string $description, ?array $characteristics = null): ViewProductDTO
    {
        return new ViewProductDTO(
            id: 3,
            title: 'Burberry In Motion',
            slug: 'burberry-in-motion',
            h1: 'Burberry In Motion EDT',
            description: $description,
            brandTitle: 'Burberry',
            category: new ViewProductCategoryDTO(5, 'Perfume', 'perfume', 'perfumery', 'Perfumery', 1),
            priceMinorUnits: 12000,
            oldPriceMinorUnits: 13000,
            currencyCode: 'USD',
            availableUnits: $availableUnits,
            isNew: true,
            isHit: false,
            images: [],
            characteristics: $characteristics ?? [new ViewProductCharacteristicDTO('Volume', 'ml', '50')],
            seo_title: null,
            seo_description: null,
        );
    }

    private function render(ViewProductPageDTO $productPage): string
    {
        self::bootKernel();
        $request = Request::create('/product/'.$productPage->product->slug);
        $request->attributes->set('_route', 'product');
        $request->attributes->set('_route_params', ['slug' => $productPage->product->slug]);
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            return static::getContainer()->get('twig')
                ->load('product.html.twig')
                ->renderBlock('content', ['productPage' => $productPage]);
        } finally {
            $requestStack->pop();
        }
    }
}
