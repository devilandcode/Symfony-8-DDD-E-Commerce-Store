<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Cart\Application\FrontUseCases\GetCart\GetCartHandler;
use App\Content\Application\Page\FrontUseCases\Exception\PageNotFoundException;
use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Content\Domain\Entity\Page;
use App\Content\Domain\Repository\PageContentRepositoryInterface;
use App\Content\Domain\Repository\PageRepositoryInterface;
use App\Shared\Domain\ValueObject\Slug;
use App\Ordering\Application\Delivery\FrontUseCases\ListActivePickupPoints\ListActivePickupPointsHandler;
use App\Ordering\Application\Order\FrontUseCases\QuoteCartPromo\QuoteCartPromoHandler;
use App\Tests\Ordering\Double\FakePromoCodeProvider;
use App\Tests\Ordering\Double\InMemoryDeliveryRepository;
use App\Web\Application\CartPage\CartSummaryComposer;
use App\Web\Application\CartPage\Handler\GetCartPageHandler;
use App\Tests\Cart\Double\FakeCartProductProvider;
use App\Tests\Cart\Double\FakeOwnerProvider;
use App\Tests\Cart\Double\InMemoryCartRepository;
use PHPUnit\Framework\TestCase;

final class GetCartPageHandlerTest extends TestCase
{
    public function testItCombinesTheCartPageAndTheCart(): void
    {
        $page = Page::create('Cart', new Slug('cart'), null, null, null, null, null, 0, true, new \DateTime('2026-01-01 00:00:00'));
        (new \ReflectionProperty(Page::class, 'id'))->setValue($page, 3);

        $pageRepository = $this->createMock(PageRepositoryInterface::class);
        $pageRepository->expects(self::once())
            ->method('findBySlug')
            ->with(self::callback(static fn (Slug $slug): bool => 'cart' === $slug->toString()))
            ->willReturn($page);
        $pageContentRepository = $this->createMock(PageContentRepositoryInterface::class);
        $pageContentRepository->method('findByPageId')->with(3)->willReturn(null);

        $cartPage = $this->handler($pageRepository, $pageContentRepository)();

        self::assertSame('Cart', $cartPage->page->title);
        self::assertTrue($cartPage->cart->isEmpty());
        self::assertSame([], $cartPage->summary->totals);
        self::assertSame([], $cartPage->pickupPoints, 'Pickup points are only needed for a non-empty cart.');
    }

    public function testMissingCartPageIsReportedAsPageNotFound(): void
    {
        $pageRepository = $this->createMock(PageRepositoryInterface::class);
        $pageRepository->method('findBySlug')->willReturn(null);

        $this->expectException(PageNotFoundException::class);

        ($this->handler($pageRepository, $this->createMock(PageContentRepositoryInterface::class)))();
    }

    private function handler(PageRepositoryInterface $pages, PageContentRepositoryInterface $contents): GetCartPageHandler
    {
        return new GetCartPageHandler(
            new FindPageBySlugHandler($pages, $contents),
            new GetCartHandler(new InMemoryCartRepository(), new FakeOwnerProvider(null), new FakeCartProductProvider([])),
            new CartSummaryComposer(new QuoteCartPromoHandler(new FakePromoCodeProvider())),
            new ListActivePickupPointsHandler(new InMemoryDeliveryRepository()),
        );
    }
}
