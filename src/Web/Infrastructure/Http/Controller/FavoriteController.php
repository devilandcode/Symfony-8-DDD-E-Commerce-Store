<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Favorite\Application\FrontUseCases\AddToFavorites\AddToFavoritesHandler;
use App\Favorite\Application\FrontUseCases\RemoveFromFavorites\RemoveFromFavoritesHandler;
use App\Web\Application\FavoritePage\Handler\GetFavoritePageHandler;
use App\Web\Infrastructure\Http\Request\FavoritePageQueryParameters;
use App\Web\Infrastructure\Http\Request\FavoriteProductParameters;
use App\Web\Infrastructure\Http\Request\MapFavoriteProductPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class FavoriteController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'app';
    public const string CSRF_HEADER = 'X-CSRF-Token';

    public function __construct(
        private readonly AddToFavoritesHandler $addToFavorites,
        private readonly RemoveFromFavoritesHandler $removeFromFavorites,
        private readonly GetFavoritePageHandler $getFavoritePage,
    ) {
    }

    #[Route('/favorites', name: 'favorite.index', methods: ['GET'])]
    public function index(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        FavoritePageQueryParameters $query = new FavoritePageQueryParameters(),
    ): Response {
        $favorites = ($this->getFavoritePage)($query->toPageNumber());

        return $this->render('favorites.html.twig', [
            'favorites' => $favorites,
            'page' => $favorites,
        ]);
    }

    #[Route('/favorite/add', name: 'favorite.add', methods: ['POST'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'POST', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function add(#[MapFavoriteProductPayload] FavoriteProductParameters $parameters): JsonResponse
    {
        $summary = ($this->addToFavorites)($parameters->toDto());

        return $this->json([
            'success' => true,
            'favoriteCount' => $summary->count,
            'productId' => $parameters->productId,
        ]);
    }

    #[Route('/favorite/remove', name: 'favorite.remove', methods: ['DELETE'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'DELETE', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function remove(#[MapFavoriteProductPayload] FavoriteProductParameters $parameters): JsonResponse
    {
        $summary = ($this->removeFromFavorites)($parameters->toDto());

        return $this->json([
            'success' => true,
            'favoriteCount' => $summary->count,
            'productId' => $parameters->productId,
        ]);
    }
}
