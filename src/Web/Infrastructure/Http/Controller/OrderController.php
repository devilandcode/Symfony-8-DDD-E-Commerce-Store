<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Customer\Infrastructure\Security\SecurityUser;
use App\Ordering\Application\Exception\OrderingApplicationException;
use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Order\FrontUseCases\Exception\InvalidPromoCodeException;
use App\Ordering\Application\Order\FrontUseCases\GetOrderSuccess\GetOrderSuccessHandler;
use App\Ordering\Application\Order\FrontUseCases\Input\GetOrderSuccessDTO;
use App\Ordering\Application\Order\FrontUseCases\PlaceOrder\PlaceOrderHandler;
use App\Ordering\Domain\Exception\OrderingDomainException;
use App\Web\Application\CartPage\Handler\GetCartPageHandler;
use App\Web\Infrastructure\Http\Form\Checkout\CheckoutFormData;
use App\Web\Infrastructure\Http\Form\Checkout\CheckoutFormFactory;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use App\Web\Infrastructure\Session\PlacedOrderStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    public function __construct(
        private readonly GetCartPageHandler $getCartPage,
        private readonly CheckoutFormFactory $checkoutForms,
        private readonly PlaceOrderHandler $placeOrder,
        private readonly GetOrderSuccessHandler $getOrderSuccess,
        private readonly AppliedPromoCodeStorage $promoCodes,
        private readonly PlacedOrderStorage $placedOrders,
    ) {
    }

    /** Checkout form submission (POST-redirect-GET). Errors re-render the cart page with the entered values. */
    #[Route('/checkout', name: 'order.place', methods: ['POST'])]
    public function place(Request $request): Response
    {
        $cartPage = ($this->getCartPage)($this->promoCodes->get());
        if ($cartPage->cart->isEmpty()) {
            return $this->redirectToRoute('cart.index', status: Response::HTTP_SEE_OTHER);
        }

        $form = $this->checkoutForms->create($cartPage);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->redirectToRoute('cart.index', status: Response::HTTP_SEE_OTHER);
        }

        if ($form->isValid()) {
            /** @var CheckoutFormData $data */
            $data = $form->getData();

            try {
                $placed = ($this->placeOrder)($data->toPlaceOrderDto($this->customerId()));

                $this->placedOrders->remember($placed->accessToken);
                $this->promoCodes->forget();

                return $this->redirectToRoute('order.success', ['token' => $placed->accessToken], Response::HTTP_SEE_OTHER);
            } catch (OrderingApplicationException|OrderingDomainException $exception) {
                $this->addBusinessError($form, $exception);
            }

            $cartPage = ($this->getCartPage)($this->promoCodes->get());
        }

        return $this->render('cart.html.twig', [
            'cartPage' => $cartPage,
            'checkoutForm' => $form->createView(),
        ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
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

    private function addBusinessError(FormInterface $form, \RuntimeException|\DomainException $exception): void
    {
        $field = match (true) {
            $exception instanceof InvalidPromoCodeException => 'promoCode',
            $exception instanceof PickupPointUnavailableException => 'pickupPoint',
            default => null,
        };

        if ($exception instanceof InvalidPromoCodeException) {
            $this->promoCodes->forget();
        }

        (null === $field ? $form : $form->get($field))->addError(new FormError($exception->getMessage()));
    }

    private function customerId(): ?int
    {
        $user = $this->getUser();

        return $user instanceof SecurityUser ? $user->getId() : null;
    }
}
