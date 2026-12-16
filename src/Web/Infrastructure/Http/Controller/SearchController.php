<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Web\Application\ProductSearch\Handler\SearchProductsByNameHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    public function __construct(
        private readonly SearchProductsByNameHandler $searchProductsByName,
    ) {
    }

    #[Route('/search', name: 'product.search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $result = ($this->searchProductsByName)($request->query->getString('q'));

        return $this->render('search/_results.html.twig', [
            'products' => $result->products,
            'wasSearched' => $result->wasSearched,
        ]);
    }
}
