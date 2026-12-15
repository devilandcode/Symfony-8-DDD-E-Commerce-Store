<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Storefront;

use App\Catalog\Application\Category\AdminUseCases\DeleteCategory\DeleteCategoryHandler;
use App\Catalog\Application\Category\FrontUseCases\ListCategory\ListActiveRootCategoryHandler;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Repository\CategoryRepositoryInterface;
use App\Content\Application\SiteMenu\AdminUseCases\DeleteMenu\DeleteMenuHandler;
use App\Content\Application\SiteMenu\FrontUseCases\ListActiveRootMenus\ListActiveRootMenusHandler;
use App\Content\Domain\Entity\SiteMenu;
use App\Content\Domain\Repository\SiteMenuRepositoryInterface;
use App\Setting\Application\AdminUseCases\SettingsManager\SettingsManager;
use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Setting\Application\SettingsDataFactory;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContactsSettings;
use App\Setting\Domain\ValueObject\ContentSettings;
use App\Setting\Domain\ValueObject\PromoSettings;
use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\FlusherInterface;
use App\Shared\Domain\ValueObject\Slug;
use App\Shared\Infrastructure\Cache\Psr6StorefrontReadCache;
use App\Shared\Infrastructure\Storefront\CachedStorefrontGlobals;
use App\Tests\Setting\Double\InMemorySettingSectionRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class CachedStorefrontGlobalsTest extends TestCase
{
    public function testActiveRootMenusAreReusedUntilAMenuIsDeleted(): void
    {
        $parent = SiteMenu::create('Parent', null, true, new Slug('parent-link'), 1, true, new \DateTime());
        $child = SiteMenu::create('Child', $parent, false, new Slug('child-link'), 2, true, new \DateTime());
        $parent->getChildren()->add($child);

        $repository = $this->createMock(SiteMenuRepositoryInterface::class);
        $repository->expects(self::exactly(2))->method('findActiveRoots')->willReturn([$parent]);
        $repository->method('findById')->willReturn($parent);

        $cache = new Psr6StorefrontReadCache(new ArrayAdapter(), new NullLogger());
        $globals = $this->globals(cache: $cache, menus: $repository);

        $globals->siteMenus();
        $second = $globals->siteMenus();

        self::assertSame('Parent', $second[0]->title);
        self::assertFalse($second[0]->children[0]->hasSlug);
        self::assertSame('child-link', $second[0]->children[0]->slug->toString());

        (new DeleteMenuHandler($repository, new ImmediateFlusher(), $cache))(1);

        $third = $globals->siteMenus();
        self::assertSame('child-link', $third[0]->children[0]->slug->toString());
    }

    public function testRootCategoriesAreReusedUntilACategoryIsDeleted(): void
    {
        $now = new \DateTime();
        $parent = Category::create('Parent', new Slug('parent-cat'), null, null, 0, null, null, null, null, 0, true, $now);
        $child = Category::create('Child', new Slug('child-cat'), null, $parent, 1, null, null, null, null, 0, true, $now);
        $parent->getChildren()->add($child);

        $repository = $this->createMock(CategoryRepositoryInterface::class);
        $repository->expects(self::exactly(2))->method('getRootCategories')->willReturn([$parent]);
        $repository->method('findById')->willReturn($parent);
        $repository->method('hasProducts')->willReturn(false);

        $cache = new Psr6StorefrontReadCache(new ArrayAdapter(), new NullLogger());
        $globals = $this->globals(cache: $cache, categories: $repository);

        $globals->menuCategories();
        $second = $globals->menuCategories();

        self::assertSame('parent-cat', $second[0]->slug->toString());
        self::assertSame('Child', $second[0]->children[0]->title);
        self::assertSame('child-cat', $second[0]->children[0]->slug->toString());

        (new DeleteCategoryHandler($repository, new ImmediateFlusher(), $cache))(1);

        $third = $globals->menuCategories();
        self::assertSame('child-cat', $third[0]->children[0]->slug->toString());
    }

    public function testLayoutSettingsAreReusedUntilContactOrContentSettingsChange(): void
    {
        $store = new InMemorySettingSectionRepository();
        $settings = new CountingSettingSectionRepository($store);
        $cache = new Psr6StorefrontReadCache(new ArrayAdapter(), new NullLogger());
        $globals = $this->globals(cache: $cache, settings: $settings);
        $manager = new SettingsManager($store, new SettingsDataFactory(), new ImmediateFlusher(), $cache);

        $globals->settings();
        $globals->settings();
        self::assertSame(2, $settings->reads);

        $manager->update(new PromoSettings());
        $globals->settings();
        self::assertSame(2, $settings->reads);

        $manager->update(new ContactsSettings(email: 'shop@example.test'));
        $fresh = $globals->settings();

        self::assertSame(4, $settings->reads);
        self::assertSame('shop@example.test', $fresh['contacts']['payload']['email']);

        $manager->update(new ContentSettings(copyright: '2026'));
        $withContent = $globals->settings();

        self::assertSame(6, $settings->reads);
        self::assertSame('2026', $withContent['content']['payload']['copyright']);
        self::assertSame('shop@example.test', $withContent['contacts']['payload']['email']);
    }

    private function globals(
        StorefrontReadCacheInterface $cache,
        ?SiteMenuRepositoryInterface $menus = null,
        ?CategoryRepositoryInterface $categories = null,
        ?SettingSectionRepositoryInterface $settings = null,
    ): CachedStorefrontGlobals {
        $settings ??= $this->createStub(SettingSectionRepositoryInterface::class);

        return new CachedStorefrontGlobals(
            $cache,
            new ListActiveRootMenusHandler($menus ?? $this->createStub(SiteMenuRepositoryInterface::class)),
            new ListContactSettingsHandler($settings),
            new ListContentSettingHandler($settings),
            new ListActiveRootCategoryHandler($categories ?? $this->createStub(CategoryRepositoryInterface::class)),
        );
    }
}

final class ImmediateFlusher implements FlusherInterface
{
    public function commit(): void
    {
    }
}

final class CountingSettingSectionRepository implements SettingSectionRepositoryInterface
{
    public int $reads = 0;

    public function __construct(private SettingSectionRepositoryInterface $inner)
    {
    }

    public function findByKey(SettingSectionKey $key): ?SettingSection
    {
        ++$this->reads;

        return $this->inner->findByKey($key);
    }

    public function save(SettingSection $section): void
    {
        $this->inner->save($section);
    }

    public function getContactSetting(): array
    {
        return $this->inner->getContactSetting();
    }
}
