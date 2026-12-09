<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Cart\Application\FrontUseCases\AddToCart\AddToCartHandler;
use App\Cart\Application\FrontUseCases\GetCart\GetCartHandler;
use App\Cart\Application\FrontUseCases\Output\CartChangeResultDTO;
use App\Cart\Application\FrontUseCases\Output\CartDTO;
use App\Cart\Application\FrontUseCases\RemoveFromCart\RemoveFromCartHandler;
use App\Cart\Application\FrontUseCases\UpdateCartItemQuantity\UpdateCartItemQuantityHandler;
use App\Customer\Application\FrontUseCases\GetContactDetails\GetContactDetailsHandler;
use App\Customer\Infrastructure\Security\SecurityUser;
use App\Web\Application\CartPage\CartSummaryComposer;
use App\Web\Application\CartPage\Handler\GetCartPageHandler;
use App\Web\Application\CartPage\Output\CartSummaryView;
use App\Web\Infrastructure\Http\Presenter\CartChangePresenter;
use App\Web\Infrastructure\Http\Request\AddToCartParameters;
use App\Web\Infrastructure\Http\Request\ApplyPromoCodeParameters;
use App\Web\Infrastructure\Http\Request\MapAddToCartPayload;
use App\Web\Infrastructure\Http\Request\MapApplyPromoCodePayload;
use App\Web\Infrastructure\Http\Request\MapRemoveFromCartPayload;
use App\Web\Infrastructure\Http\Request\MapUpdateCartItemPayload;
use App\Web\Infrastructure\Http\Request\RemoveFromCartParameters;
use App\Web\Infrastructure\Http\Request\UpdateCartItemParameters;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class CartController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'app';
    public const string CSRF_HEADER = 'X-CSRF-Token';
    public const string SUMMARY_TEMPLATE = 'cart/_summary.html.twig';

    public function __construct(
        private readonly AddToCartHandler $addToCart,
        private readonly UpdateCartItemQuantityHandler $updateCartItemQuantity,
        private readonly RemoveFromCartHandler $removeFromCart,
        private readonly GetCartPageHandler $getCartPage,
        private readonly GetCartHandler $getCart,
        private readonly CartSummaryComposer $composeSummary,
        private readonly CartChangePresenter $presenter,
        private readonly GetContactDetailsHandler $getContactDetails,
        private readonly AppliedPromoCodeStorage $promoCodes,
    ) {
    }

    #[Route('/cart', name: 'cart.index', methods: ['GET'])]
    public function getIndex(): Response
    {
        $cartPage = ($this->getCartPage)($this->promoCodes->get());

        return $this->render('cart.html.twig', [
            'cartPage' => $cartPage,
            'checkout' => $this->checkoutDefaults(),
        ]);
    }

    /**
     * @return array{firstName: string, lastName: string, email: string, phone: string, promoCode: string}
     */
    private function checkoutDefaults(): array
    {
        $user = $this->getUser();
        $contact = $user instanceof SecurityUser ? ($this->getContactDetails)($user->getId()) : null;

        return [
            'firstName' => $contact?->name ?? '',
            'lastName' => $contact?->surname ?? '',
            'email' => $contact?->email ?? '',
            'phone' => $contact?->phone ?? '',
            'promoCode' => $this->promoCodes->get() ?? '',
        ];
    }

    #[Route('/cart/add', name: 'cart.add', methods: ['POST'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'POST', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function addToCart(#[MapAddToCartPayload] AddToCartParameters $parameters): JsonResponse
    {
        $summary = ($this->addToCart)($parameters->toDto());

        return $this->json([
            'success' => true,
            'cartCount' => $summary->totalQuantity,
            'cartUrl' => $this->generateUrl('cart.index'),
        ]);
    }

    #[Route('/cart/update', name: 'cart.update', methods: ['PATCH'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'PATCH', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function updateCart(#[MapUpdateCartItemPayload] UpdateCartItemParameters $parameters): JsonResponse
    {
        $summary = ($this->updateCartItemQuantity)($parameters->toDto());
        $cart = ($this->getCart)();

        return $this->json($this->presenter->presentUpdate(
            new CartChangeResultDTO($summary, $cart),
            $parameters->productId,
            $this->renderSummary($cart),
        ));
    }

    #[Route('/cart/remove', name: 'cart.remove', methods: ['DELETE'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'DELETE', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function removeCart(#[MapRemoveFromCartPayload] RemoveFromCartParameters $parameters): JsonResponse
    {
        $summary = ($this->removeFromCart)($parameters->toDto());
        $cart = ($this->getCart)();

        return $this->json($this->presenter->presentRemoval(
            new CartChangeResultDTO($summary, $cart),
            $parameters->productId,
            $this->renderSummary($cart),
        ));
    }

    #[Route('/cart/promo', name: 'cart.promo', methods: ['POST'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'POST', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function applyPromoCode(#[MapApplyPromoCodePayload] ApplyPromoCodeParameters $parameters): JsonResponse
    {
        $code = trim($parameters->code);
        $cart = ($this->getCart)();
        $summary = ($this->composeSummary)($cart, $code);

        if ('' === $code) {
            $this->promoCodes->forget();

            return $this->promoResponse(true, 'The promo code was removed.', $summary);
        }

        if ($summary->promo->rejected) {
            $this->promoCodes->forget();

            return $this->promoResponse(false, 'The promo code is invalid or no longer active.', $summary, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->promoCodes->remember($code);

        return $this->promoResponse(
            true,
            sprintf('Promo code "%s" applied: %d%% off.', $summary->promo->code, $summary->promo->percentage),
            $summary,
        );
    }

    private function promoResponse(bool $success, string $message, CartSummaryView $summary, int $status = Response::HTTP_OK): JsonResponse
    {
        return $this->json([
            'success' => $success,
            'message' => $message,
            'promoApplied' => $summary->promo->isApplied(),
            'summaryHtml' => $this->renderView(self::SUMMARY_TEMPLATE, ['summary' => $summary]),
        ], $status);
    }

    private function renderSummary(CartDTO $cart): string
    {
        return $this->renderView(self::SUMMARY_TEMPLATE, [
            'summary' => ($this->composeSummary)($cart, $this->promoCodes->get()),
        ]);
    }
}
