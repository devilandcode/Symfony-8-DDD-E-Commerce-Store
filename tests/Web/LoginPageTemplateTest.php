<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Content\Application\Page\FrontUseCases\Output\PageContentView;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class LoginPageTemplateTest extends KernelTestCase
{
    public function testItRendersSymfonyFormLoginAndBreadcrumbs(): void
    {
        self::bootKernel();
        $request = Request::create('/login');
        $request->attributes->set('_route', 'app_login');
        $request->attributes->set('_route_params', []);
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = static::getContainer()->get('twig')
                ->load('account/login.html.twig')
                ->renderBlock('content', [
                    'page' => new ViewPageDTO(
                        title: 'Login',
                        h1: null,
                        desc: null,
                        content: null,
                        seo_title: null,
                        seo_description: null,
                        pageContent: PageContentView::empty(),
                    ),
                    'last_username' => 'customer@example.test',
                    'error' => null,
                ]);
        } finally {
            $requestStack->pop();
        }

        self::assertStringContainsString('method="post" action="/login"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('name="password"', $html);
        self::assertStringContainsString('name="_csrf_token"', $html);
        self::assertStringContainsString('customer@example.test', $html);
        self::assertStringContainsString('itemtype="https://schema.org/BreadcrumbList"', $html);
    }
}
