<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Domain\Entity\Category;
use App\Shared\Domain\ValueObject\Slug;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class MobileMenuTemplateTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testLayoutIncludesTheCategorySidebarToggledByTheBurger(): void
    {
        $parent = Category::create('Mobile parent', new Slug('mobile-menu-parent'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $child = Category::create('Mobile child', new Slug('mobile-menu-child'), null, $parent, 1, null, null, null, null, 0, true, new \DateTime());
        $this->entityManager->persist($parent);
        $this->entityManager->persist($child);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        try {
            $html = self::getContainer()->get('twig')->render('layouts/main.html.twig');
        } finally {
            $requestStack->pop();
        }

        self::assertStringContainsString('_js-b-toggle-mobile-menu', $html);
        self::assertStringContainsString('s-mobile-menu _js-s-toggle-mobile-menu', $html);
        self::assertStringContainsString('Mobile parent', $html);
        self::assertStringContainsString('Mobile child', $html);
        self::assertStringContainsString('/catalog/mobile-menu-parent', $html);
        self::assertStringContainsString('/catalog/mobile-menu-parent/mobile-menu-child', $html);
        self::assertStringContainsString('_js-b-dropper', $html);
    }
}
