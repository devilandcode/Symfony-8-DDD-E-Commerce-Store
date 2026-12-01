<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller\Account;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Shared\Domain\ValueObject\Slug;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;


final class LoginController extends AbstractController
{
    public function __construct(private readonly FindPageBySlugHandler $findPageBySlugHandler)
    {
    }

    #[Route('/login', name: 'app_login')]
    public function getLogin(AuthenticationUtils $authenticationUtils): Response
    {
        $page = ($this->findPageBySlugHandler)(new Slug('login'));

        return $this->render('account/login.html.twig', [
            'page' => $page,
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }
}
