<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Content\Application\Page\FrontUseCases\Output\PageContentView;
use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContactsSettings;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class ContactsPageTemplateTest extends KernelTestCase
{
    public function testItRendersPageContentAndPublicContactSettings(): void
    {
        self::bootKernel();
        static::getContainer()->set(SettingSectionRepositoryInterface::class, new class implements SettingSectionRepositoryInterface {
            public function findByKey(SettingSectionKey $key): ?SettingSection
            {
                return SettingSectionKey::CONTACTS === $key
                    ? new SettingSection(new ContactsSettings(
                        email: 'shop@example.test',
                        email_callback: 'private@example.test',
                        companyInfo: 'Company information',
                        footerShop1: 'Store address one',
                        footerShop2: 'Store address two',
                    ))
                    : null;
            }

            public function save(SettingSection $section): void
            {
            }

            public function getContactSetting(): array
            {
                return [];
            }
        });

        $request = Request::create('/contacts');
        $request->attributes->set('_route', 'contacts');
        $request->attributes->set('_route_params', []);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = static::getContainer()->get('twig')
                ->load('contacts.html.twig')
                ->renderBlock('content', [
                    'page' => new ViewPageDTO(
                        title: 'Contacts title',
                        h1: 'Contact us',
                        desc: 'Page description',
                        content: '<p>Page content</p>',
                        seo_title: 'Contacts',
                        seo_description: 'Contact details',
                        pageContent: PageContentView::empty(),
                    ),
                ]);
        } finally {
            $requestStack->pop();
        }

        self::assertStringContainsString('Contact us', $html);
        self::assertStringContainsString('Page description', $html);
        self::assertStringContainsString('<p>Page content</p>', $html);
        self::assertStringContainsString('Store address one', $html);
        self::assertStringContainsString('Store address two', $html);
        self::assertStringContainsString('mailto:shop@example.test', $html);
        self::assertStringContainsString('Company information', $html);
        self::assertStringNotContainsString('private@example.test', $html);
    }
}
