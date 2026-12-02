<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller\Account;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Shared\Domain\ValueObject\Slug;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountController extends AbstractController
{
    public function __construct(private readonly FindPageBySlugHandler $findPageBySlugHandler)
    {}

    #[Route('/account', name: 'account.index', methods: ['GET'])]
    public function getAccount(): Response
    {
        $page = ($this->findPageBySlugHandler)(new Slug('account/index'));

        return $this->render('account/index.html.twig', [
            'page' => $page,
        ]);
    }
}
