<?php

declare(strict_types=1);

namespace App\Customer\Infrastructure\Http\EventListener;

use App\Customer\Application\FrontUseCases\Exception\UserEmailAlreadyInUseException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class RegisterUserExceptionEventListener
{
    private const string REGISTER_ROUTE = 'register';

    public function onKernelException(ExceptionEvent $event): void
    {
        if (self::REGISTER_ROUTE !== $event->getRequest()->attributes->get('_route')) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof UserEmailAlreadyInUseException) {
            $event->setResponse($this->errors(['email' => [$exception->getMessage()]], Response::HTTP_CONFLICT));

            return;
        }

        if ($exception instanceof \InvalidArgumentException) {
            $event->setResponse($this->errors(['form' => [$exception->getMessage()]], Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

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
