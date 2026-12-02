<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller\Account;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Shared\Domain\ValueObject\Slug;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterController extends AbstractController
{
    public function __construct(private readonly FindPageBySlugHandler $findPageBySlugHandler)
    {}

    #[Route('/register', name: 'app_register')]
    public function getRegister(): Response
    {
        $page = ($this->findPageBySlugHandler)(new Slug('register'));

        return $this->render('account/register.html.twig', [
            'page' => $page,
        ]);
    }
}
