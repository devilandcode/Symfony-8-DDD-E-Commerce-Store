<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\EventListener;

use App\Favorite\Application\FrontUseCases\Exception\ProductNotFavoritableException;
use App\Favorite\Application\FrontUseCases\Exception\ProductNotFoundException;
use App\Favorite\Domain\Exception\ProductNotInFavoritesException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;

final class FavoriteExceptionEventListener
{
    /** @var list<string> */
    private const array FAVORITE_JSON_ROUTES = ['favorite.add', 'favorite.remove'];

    /** @var array<class-string<\Throwable>, int> */
    private const array BUSINESS_EXCEPTION_STATUS = [
        ProductNotFoundException::class => Response::HTTP_NOT_FOUND,
        ProductNotInFavoritesException::class => Response::HTTP_NOT_FOUND,
        ProductNotFavoritableException::class => Response::HTTP_CONFLICT,
    ];

    public function onKernelException(ExceptionEvent $event): void
    {
        if (!\in_array($event->getRequest()->attributes->get('_route'), self::FAVORITE_JSON_ROUTES, true)) {
            return;
        }

        $exception = $event->getThrowable();

        foreach (self::BUSINESS_EXCEPTION_STATUS as $class => $status) {
            if ($exception instanceof $class) {
                $event->setResponse($this->failure($exception->getMessage(), $status));

                return;
            }
        }

        if ($exception instanceof InvalidCsrfTokenException) {
            $event->setResponse($this->failure('Invalid CSRF token.', Response::HTTP_FORBIDDEN));

            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $event->setResponse($this->failure(Response::$statusTexts[$status] ?? 'Error', $status));
        }
    }

    private function failure(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['success' => false, 'message' => $message], $status);
    }
}
