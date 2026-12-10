<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Favorite\Application\FrontUseCases\AddToFavorites\AddToFavoritesHandler;
use App\Favorite\Application\FrontUseCases\RemoveFromFavorites\RemoveFromFavoritesHandler;
use App\Web\Infrastructure\Http\Request\FavoriteProductParameters;
use App\Web\Infrastructure\Http\Request\MapFavoriteProductPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class FavoriteController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'app';
    public const string CSRF_HEADER = 'X-CSRF-Token';

    public function __construct(
        private readonly AddToFavoritesHandler $addToFavorites,
        private readonly RemoveFromFavoritesHandler $removeFromFavorites,
    ) {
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
