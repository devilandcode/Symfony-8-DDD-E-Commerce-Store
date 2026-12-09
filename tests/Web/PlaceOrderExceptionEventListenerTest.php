<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Order\FrontUseCases\Exception\EmptyCartException;
use App\Ordering\Application\Order\FrontUseCases\Exception\InvalidPromoCodeException;
use App\Ordering\Domain\Exception\InvalidOrderDataException;
use App\Web\Infrastructure\Http\EventListener\PlaceOrderExceptionEventListener;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class PlaceOrderExceptionEventListenerTest extends TestCase
{
    private Request $request;
    private Session $session;
    private PlaceOrderExceptionEventListener $listener;

    protected function setUp(): void
    {
        $this->request = Request::create('/checkout', 'POST');
        $this->request->attributes->set('_route', 'order.place');
        $this->session = new Session(new MockArraySessionStorage());
        $this->request->setSession($this->session);

        $requestStack = new RequestStack();
        $requestStack->push($this->request);
        $promoCodes = new AppliedPromoCodeStorage($requestStack);
        $promoCodes->remember('TEN');

        $this->listener = new PlaceOrderExceptionEventListener($promoCodes);
    }

    public function testValidationViolationsKeepTheirFieldPaths(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Please enter your last name.', '', [], null, 'lastName', ''),
            new ConstraintViolation('Please choose a pickup point.', '', [], null, 'pickupPoint', ''),
        ]);
        $event = $this->event(new HttpException(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'Please enter your last name.',
            new ValidationFailedException(null, $violations),
        ));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $event->getResponse()?->getStatusCode());
        self::assertSame([
            'errors' => [
                'lastName' => ['Please enter your last name.'],
                'pickupPoint' => ['Please choose a pickup point.'],
            ],
        ], $this->payload($event));
        self::assertSame('TEN', $this->session->get('checkout.promo_code'));
    }

    public function testInvalidCsrfTokenBecomesForbidden(): void
    {
        $event = $this->event(new InvalidCsrfTokenException('Invalid CSRF token.'));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_FORBIDDEN, $event->getResponse()?->getStatusCode());
        self::assertSame(['errors' => ['form' => ['Invalid CSRF token.']]], $this->payload($event));
    }

    public function testAnInvalidPromoCodeIsAFieldErrorAndClearsTheStoredCode(): void
    {
        $event = $this->event(InvalidPromoCodeException::create());

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $event->getResponse()?->getStatusCode());
        self::assertSame(
            ['errors' => ['promoCode' => ['The promo code is invalid or no longer active.']]],
            $this->payload($event),
        );
        self::assertNull($this->session->get('checkout.promo_code'));
    }

    public function testAPickupPointFailureIsAttachedToThatField(): void
    {
        $event = $this->event(PickupPointUnavailableException::create());

        $this->listener->onKernelException($event);

        self::assertSame(
            ['errors' => ['pickupPoint' => ['The selected pickup point is not available. Please choose another one.']]],
            $this->payload($event),
        );
    }

    public function testOtherOrderingFailuresStayOnTheForm(): void
    {
        $event = $this->event(EmptyCartException::create());

        $this->listener->onKernelException($event);

        self::assertSame(['errors' => ['form' => ['Your cart is empty.']]], $this->payload($event));

        $domain = $this->event(new InvalidOrderDataException('E-mail address is invalid.'));
        $this->listener->onKernelException($domain);

        self::assertSame(['errors' => ['form' => ['E-mail address is invalid.']]], $this->payload($domain));
    }

    public function testExceptionsOnOtherRoutesAreLeftUntouched(): void
    {
        $event = $this->event(InvalidPromoCodeException::create(), 'cart.promo');

        $this->listener->onKernelException($event);

        self::assertNull($event->getResponse());
        self::assertSame('TEN', $this->session->get('checkout.promo_code'));
    }

    private function event(\Throwable $exception, string $route = 'order.place'): ExceptionEvent
    {
        $this->request->attributes->set('_route', $route);

        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ExceptionEvent $event): array
    {
        $decoded = json_decode((string) $event->getResponse()?->getContent(), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
