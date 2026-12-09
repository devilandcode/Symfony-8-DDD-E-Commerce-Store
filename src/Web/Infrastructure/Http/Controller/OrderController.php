<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Customer\Infrastructure\Security\SecurityUser;
use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Order\FrontUseCases\GetOrderSuccess\GetOrderSuccessHandler;
use App\Ordering\Application\Order\FrontUseCases\Input\GetOrderSuccessDTO;
use App\Ordering\Application\Order\FrontUseCases\PlaceOrder\PlaceOrderHandler;
use App\Web\Infrastructure\Http\Request\MapPlaceOrderPayload;
use App\Web\Infrastructure\Http\Request\PlaceOrderParameters;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use App\Web\Infrastructure\Session\PlacedOrderStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class OrderController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'app';

    public const string CSRF_HEADER = 'X-CSRF-TOKEN';

    public function __construct(
        private readonly PlaceOrderHandler $placeOrder,
        private readonly GetOrderSuccessHandler $getOrderSuccess,
        private readonly AppliedPromoCodeStorage $promoCodes,
        private readonly PlacedOrderStorage $placedOrders,
    ) {
    }

    #[Route('/checkout', name: 'order.place', methods: ['POST'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'POST', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function place(#[MapPlaceOrderPayload] PlaceOrderParameters $payload): JsonResponse
    {
        $placed = ($this->placeOrder)($payload->toPlaceOrderDto($this->customerId()));

        $this->placedOrders->remember($placed->accessToken);
        $this->promoCodes->forget();

        return $this->json(['redirect' => $this->generateUrl('order.success', ['token' => $placed->accessToken])]);
    }

    #[Route('/order/success/{token}', name: 'order.success', requirements: ['token' => '[0-9a-f]{64}'], methods: ['GET'])]
    public function success(string $token): Response
    {
        try {
            $order = ($this->getOrderSuccess)(new GetOrderSuccessDTO($token, $this->placedOrders->tokens(), $this->customerId()));
        } catch (OrderNotFoundException) {
            throw $this->createNotFoundException('Order not found.');
        }

        $response = $this->render('order/success.html.twig', [
            'order' => $order,
            'page' => [
                'title' => 'Order placed',
                'h1' => 'Thank you for your order',
                'seo_title' => 'Order placed',
                'seo_description' => '',
            ],
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    private function customerId(): ?int
    {
        $user = $this->getUser();

        return $user instanceof SecurityUser ? $user->getId() : null;
    }
}
