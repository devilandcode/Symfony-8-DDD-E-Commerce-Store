<?php

declare(strict_types=1);

namespace App\Tests\Customer\Infrastructure\Http;

use App\Customer\Application\FrontUseCases\Exception\UserEmailAlreadyInUseException;
use App\Customer\Infrastructure\Http\EventListener\RegisterUserExceptionEventListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class RegisterUserExceptionEventListenerTest extends TestCase
{
    private RegisterUserExceptionEventListener $listener;

    protected function setUp(): void
    {
        $this->listener = new RegisterUserExceptionEventListener();
    }

    public function testDuplicateEmailBecomesAConflictForTheEmailField(): void
    {
        $event = $this->event(new UserEmailAlreadyInUseException('A user with email "alice@example.com" already exists.'));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_CONFLICT, $event->getResponse()?->getStatusCode());
        self::assertSame(
            ['errors' => ['email' => ['A user with email "alice@example.com" already exists.']]],
            $this->payload($event),
        );
    }

    public function testInvalidArgumentBecomesAnUnprocessableFormError(): void
    {
        $event = $this->event(new \InvalidArgumentException('Name cannot be empty.'));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $event->getResponse()?->getStatusCode());
        self::assertSame(['errors' => ['form' => ['Name cannot be empty.']]], $this->payload($event));
    }

    public function testInvalidCsrfTokenBecomesForbidden(): void
    {
        $event = $this->event(new InvalidCsrfTokenException('Invalid CSRF token.'));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_FORBIDDEN, $event->getResponse()?->getStatusCode());
        self::assertSame(['errors' => ['form' => ['Invalid CSRF token.']]], $this->payload($event));
    }

    public function testValidationViolationsKeepTheirFieldPaths(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Please enter your name.', '', [], null, 'name', ''),
            new ConstraintViolation('Please repeat the same password.', '', [], null, 'passwordRepeat', ''),
        ]);
        $event = $this->event(new HttpException(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'Please enter your name.',
            new ValidationFailedException(null, $violations),
        ));

        $this->listener->onKernelException($event);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $event->getResponse()?->getStatusCode());
        self::assertSame([
            'errors' => [
                'name' => ['Please enter your name.'],
                'passwordRepeat' => ['Please repeat the same password.'],
            ],
        ], $this->payload($event));
    }

    public function testExceptionsOnOtherRoutesAreLeftUntouched(): void
    {
        $event = $this->event(new UserEmailAlreadyInUseException('taken'), 'cart.add');

        $this->listener->onKernelException($event);

        self::assertNull($event->getResponse());
    }

    private function event(\Throwable $exception, string $route = 'register'): ExceptionEvent
    {
        $request = Request::create('/register', 'POST');
        $request->attributes->set('_route', $route);

        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            $request,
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
