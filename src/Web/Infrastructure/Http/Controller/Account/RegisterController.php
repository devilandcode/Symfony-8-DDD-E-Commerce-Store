<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Controller\Account;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Customer\Application\FrontUseCases\RegisterUser\RegisterUserHandler;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Infrastructure\Http\Request\MapRegisterUserPayload;
use App\Web\Infrastructure\Http\Request\RegisterUserParameters;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class RegisterController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'app';

    public const string CSRF_HEADER = 'X-CSRF-TOKEN';

    public function __construct(
        private readonly FindPageBySlugHandler $findPageBySlugHandler,
        private readonly RegisterUserHandler $registerUser,
    ) {
    }

    #[Route('/register', name: 'app_register', methods: ['GET'])]
    public function getRegister(): Response
    {
        $page = ($this->findPageBySlugHandler)(new Slug('register'));

        return $this->render('account/register.html.twig', [
            'page' => $page,
        ]);
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, tokenKey: self::CSRF_HEADER, methods: 'POST', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function registerUser(#[MapRegisterUserPayload] RegisterUserParameters $payload): JsonResponse
    {
        ($this->registerUser)($payload->toDto());

        return $this->json(['redirect' => $this->generateUrl('app_login')]);
    }
}
