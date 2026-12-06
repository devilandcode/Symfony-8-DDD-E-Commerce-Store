<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Shared\Domain\ValueObject\Slug;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    public function __construct(private readonly FindPageBySlugHandler $findPageBySlug)
    {}

    #[Route('/contacts', name: 'contacts', methods: ['GET'])]
    public function getIndex(): Response
    {
        return $this->render('contacts.html.twig', [
            'page' => ($this->findPageBySlug)(new Slug('contacts')),
        ]);
    }
}
