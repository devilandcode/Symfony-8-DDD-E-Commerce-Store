<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\EventListener;

use App\Ordering\Application\Exception\OrderingApplicationException;
use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Order\FrontUseCases\Exception\InvalidPromoCodeException;
use App\Ordering\Application\Order\FrontUseCases\Exception\PersonalDataConsentRequiredException;
use App\Ordering\Domain\Exception\OrderingDomainException;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class PlaceOrderExceptionEventListener
{
    private const string ROUTE = 'order.place';

    public function __construct(private readonly AppliedPromoCodeStorage $promoCodes)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if (self::ROUTE !== $event->getRequest()->attributes->get('_route')) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof InvalidCsrfTokenException) {
            $event->setResponse($this->errors(['form' => ['Invalid CSRF token.']], Response::HTTP_FORBIDDEN));

            return;
        }

        $validationException = $exception instanceof ValidationFailedException ? $exception : $exception->getPrevious();
        if ($validationException instanceof ValidationFailedException) {
            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : Response::HTTP_UNPROCESSABLE_ENTITY;
            $event->setResponse($this->errors($this->violationErrors($validationException), $status));

            return;
        }

        if ($exception instanceof OrderingApplicationException || $exception instanceof OrderingDomainException) {
            if ($exception instanceof InvalidPromoCodeException) {
                $this->promoCodes->forget();
            }

            $field = match (true) {
                $exception instanceof InvalidPromoCodeException => 'promoCode',
                $exception instanceof PickupPointUnavailableException => 'pickupPoint',
                $exception instanceof PersonalDataConsentRequiredException => 'personalDataConsent',
                default => 'form',
            };

            $event->setResponse($this->errors([$field => [$exception->getMessage()]], Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $event->setResponse($this->errors(
                ['form' => [Response::$statusTexts[$status] ?? 'Error']],
                $status,
            ));
        }
    }

    /**
     * @param array<string, list<string>> $errors
     */
    private function errors(array $errors, int $status): JsonResponse
    {
        return new JsonResponse(['errors' => $errors], $status);
    }

    /**
     * @return array<string, list<string>>
     */
    private function violationErrors(ValidationFailedException $exception): array
    {
        $errors = [];
        foreach ($exception->getViolations() as $violation) {
            $field = $violation->getPropertyPath();
            $errors['' === $field ? 'form' : $field][] = $violation->getMessage();
        }

        return $errors;
    }
}
