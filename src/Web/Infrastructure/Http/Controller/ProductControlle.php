<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{

    #[Route('/product/{slug}', name: 'product', methods: ['GET'])]
    public function getProduct(): Response
    {

        return $this->render('product.html.twig');
    }
}
