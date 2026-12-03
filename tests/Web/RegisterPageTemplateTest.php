<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Content\Application\Page\FrontUseCases\Output\PageContentView;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class RegisterPageTemplateTest extends KernelTestCase
{
    public function testItRendersRegistrationFieldsAndAction(): void
    {
        self::bootKernel();
        $request = Request::create('/register');
        $request->attributes->set('_route', 'app_register');
        $request->attributes->set('_route_params', []);
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = static::getContainer()->get('twig')
                ->load('account/register.html.twig')
                ->renderBlock('content', [
                    'page' => new ViewPageDTO(
                        title: 'Register',
                        h1: null,
                        desc: null,
                        content: null,
                        seo_title: null,
                        seo_description: null,
                        pageContent: PageContentView::empty(),
                    ),
                ]);
        } finally {
            $requestStack->pop();
        }

        self::assertStringContainsString('method="post" action="/register"', $html);
        self::assertStringContainsString('name="name"', $html);
        self::assertStringContainsString('name="surname"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('name="phone"', $html);
        self::assertStringContainsString('name="password"', $html);
        self::assertStringContainsString('name="passwordRepeat"', $html);
        self::assertStringContainsString('name="agree"', $html);
    }
}
