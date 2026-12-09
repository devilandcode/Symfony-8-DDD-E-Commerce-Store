<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Cart\Application\FrontUseCases\Output\CartDTO;
use App\Cart\Application\FrontUseCases\Output\CartItemDTO;
use App\Cart\Application\FrontUseCases\Output\CartTotalDTO;
use App\Content\Application\Page\FrontUseCases\Output\PageContentView;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use App\Ordering\Application\Delivery\FrontUseCases\Output\PickupPointViewDTO;
use App\Ordering\Application\Order\FrontUseCases\Output\CartPromoQuoteDTO;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Web\Application\CartPage\Output\CartSummaryTotalView;
use App\Web\Application\CartPage\Output\CartSummaryView;
use App\Web\Application\CartPage\Output\ViewCartPageDTO;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class CartPageTemplateTest extends KernelTestCase
{
    public function testEmptyCartRendersTheEmptyState(): void
    {
        $html = $this->renderCart(CartDTO::empty());

        self::assertStringContainsString('w-cart-empty xl-pt-40 pt-20 _js-cart-empty"', $html);
        self::assertStringNotContainsString('w-cart-list-item', $html);
        self::assertStringNotContainsString('Order total', $html);
        self::assertStringNotContainsString('_js-checkout-form', $html);
    }

    public function testCartLinesAndTotalsAreRenderedFromTheCart(): void
    {
        $html = $this->renderCart(new CartDTO(
            [
                new CartItemDTO(10, 'Weekend', 'Burberry', null, 2, 10000, 20000, 'BYN', 5, '100 мл', '1W - Fair Warm'),
                new CartItemDTO(11, 'Cream', 'Dior', null, 1, 550, null, 'BYN', 1),
            ],
            [new CartTotalDTO('BYN', 40550, 20000, 20550)],
        ));

        self::assertSame(2, substr_count($html, 'class="w-cart-list-item _js-cart-item"'));
        self::assertStringContainsString('<h1 class="pagetitle _h2 upper fontCor semibold color-dblue">Корзина</h1>', $html);
        self::assertStringContainsString('Weekend', $html);
        self::assertStringContainsString('Burberry', $html);
        self::assertStringContainsString('value="2"', $html);
        self::assertStringContainsString('200.00 BYN', $html);
        self::assertStringContainsString('400.00 BYN', $html);
        self::assertStringContainsString('405.50 BYN', $html);
        self::assertStringContainsString('205.50 BYN', $html);
        self::assertStringContainsString('w-cart-empty xl-pt-40 pt-20 hidden _js-cart-empty', $html);
    }

    public function testQuantityControlsDeleteLinkAndOptionalRowsAreRendered(): void
    {
        $html = $this->renderCart(new CartDTO(
            [
                new CartItemDTO(10, 'Weekend', 'Burberry', null, 2, 10000, 20000, 'BYN', 5, '100 мл', '1W - Fair Warm'),
                new CartItemDTO(11, 'Cream', 'Dior', null, 1, 550, null, 'BYN', 1),
            ],
            [new CartTotalDTO('BYN', 40550, 20000, 20550)],
        ));

        self::assertSame(2, substr_count($html, '_js-b-minus'));
        self::assertSame(2, substr_count($html, '_js-b-plus'));
        self::assertSame(2, substr_count($html, '_js-b-remove'));
        self::assertSame(2, substr_count($html, '_js-pcscontrolls'));

        // Only the product with more than one unit in stock may be increased, only the one with quantity 2 decreased.
        self::assertSame(1, substr_count($html, 'btn fcm left minus _js-b-minus"'));
        self::assertSame(1, substr_count($html, 'btn fcm right plus _js-b-plus"'));

        self::assertStringContainsString('50%', $html);
        self::assertStringContainsString('100 мл', $html);
        self::assertStringContainsString('1W - Fair Warm', $html);
        self::assertSame(1, substr_count($html, 'round-sticker-default'));
        self::assertSame(1, substr_count($html, 'Color:'));
    }

    public function testQuantityInputExposesProductIdCountAndMaxForCartJs(): void
    {
        $html = $this->renderCart(new CartDTO(
            [
                new CartItemDTO(10, 'Weekend', 'Burberry', null, 2, 10000, 20000, 'BYN', 5),
                new CartItemDTO(11, 'Cream', 'Dior', null, 1, 550, null, 'BYN', 1),
            ],
            [new CartTotalDTO('BYN', 40550, 20000, 20550)],
        ));

        self::assertStringContainsString('data-product-id="10" data-count="2" data-max="5"', $html);
        self::assertStringContainsString('data-product-id="11" data-count="1" data-max="1"', $html);
        self::assertSame(2, substr_count($html, 'data-max='));
    }

    public function testTheCheckoutFormSummaryAndPromoAreRenderedInEnglish(): void
    {
        $html = $this->renderCart(
            new CartDTO(
                [new CartItemDTO(10, 'Weekend', 'Burberry', null, 2, 10000, 20000, 'BYN', 5)],
                [new CartTotalDTO('BYN', 40000, 20000, 20000)],
            ),
            new CartPromoQuoteDTO('AUTUMN', 'Autumn sale', 15, false, ['BYN' => 3000]),
        );

        self::assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', str_replace('Корзина', '', $html));
        self::assertStringContainsString('form-checkout', $html);
        self::assertStringNotContainsString('name="checkout[', $html);
        foreach (['firstName', 'lastName', 'phone', 'email', 'comment', 'promoCode', 'personalDataConsent'] as $field) {
            self::assertStringContainsString('name="'.$field.'"', $html);
        }
        self::assertSame(2, substr_count($html, 'name="pickupPoint"'));
        self::assertStringContainsString('HV Store: Zamkovaya 27', $html);
        self::assertStringContainsString('_js-promo-apply', $html);
        self::assertStringContainsString('PLACE ORDER', $html);
        self::assertStringContainsString('Payment is made upon receipt of the goods.', $html);

        // The summary fragment that cart.js swaps must not contain any checkout form field.
        $summary = substr($html, (int) strpos($html, '<div class="_js-cart-summary">'));
        $summary = substr($summary, 0, (int) strpos($summary, 'name="personalDataConsent"'));
        self::assertStringNotContainsString('name="', $summary);
        self::assertStringContainsString('Promo code discount (15%)', $summary);
        self::assertStringContainsString('30.00 BYN', $summary);
        self::assertStringContainsString('170.00 BYN', $summary);
    }

    public function testAnInactiveLineCanOnlyBeRemoved(): void
    {
        $html = $this->renderCart(new CartDTO(
            [new CartItemDTO(
                productId: 10,
                title: 'Weekend',
                brandTitle: 'Burberry',
                image: null,
                quantity: 2,
                unitPriceMinorUnits: 10000,
                unitOldPriceMinorUnits: null,
                currencyCode: 'BYN',
                availableUnits: 5,
                isActive: false,
            )],
            [],
        ));

        self::assertStringContainsString('This product is no longer available.', $html);
        self::assertStringContainsString('data-product-id="10"', $html);
        self::assertStringNotContainsString('_js-b-plus', $html);
        self::assertStringNotContainsString('_js-b-minus', $html);
        self::assertStringContainsString('_js-b-remove', $html);
    }

    private function renderCart(CartDTO $cart, ?CartPromoQuoteDTO $promo = null): string
    {
        self::bootKernel();
        static::getContainer()->set(SettingSectionRepositoryInterface::class, new class implements SettingSectionRepositoryInterface {
            public function findByKey(SettingSectionKey $key): ?SettingSection
            {
                return null;
            }

            public function save(SettingSection $section): void
            {
            }

            public function getContactSetting(): array
            {
                return [];
            }
        });
        $request = Request::create('/cart');
        $request->attributes->set('_route', 'cart.index');
        $request->attributes->set('_route_params', []);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        $promo ??= new CartPromoQuoteDTO(null, null, null, false, []);
        $totals = [];
        foreach ($cart->totals as $total) {
            $promoDiscount = $promo->discountFor($total->currencyCode);
            $totals[] = new CartSummaryTotalView($total->currencyCode, $total->productsMinorUnits, $total->discountMinorUnits, $promoDiscount, $total->totalMinorUnits - $promoDiscount);
        }
        $cartPage = new ViewCartPageDTO(
            new ViewPageDTO('Cart', 'Корзина', null, null, null, null, new PageContentView([])),
            $cart,
            new CartSummaryView($totals, $promo),
            [new PickupPointViewDTO(1, 'HV Store', 'Zamkovaya 27'), new PickupPointViewDTO(2, 'Helen Valery', 'Minsk National Airport, 3rd floor')],
        );

        try {
            return static::getContainer()->get('twig')
                ->load('cart.html.twig')
                ->renderBlock('content', [
                    'cartPage' => $cartPage,
                    'checkout' => [
                        'firstName' => '',
                        'lastName' => '',
                        'email' => '',
                        'phone' => '',
                        'promoCode' => '',
                    ],
                ]);
        } finally {
            $requestStack->pop();
        }
    }
}
