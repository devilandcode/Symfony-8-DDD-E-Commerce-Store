<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Web\Application\ProductPage\Handler\GetProductPageHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    public function __construct(
        private readonly GetProductPageHandler $getProductPage,
    ) {
    }

    #[Route('/product/{slug}', name: 'product', methods: ['GET'])]
    public function getProduct(string $slug): Response
    {
        $productPage = ($this->getProductPage)($slug);

        return $this->render('product.html.twig', compact('productPage'));
    }
}
