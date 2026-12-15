<?php

declare(strict_types=1);

namespace App\Tests\Content\Application;

use App\Content\Application\SiteMenu\AdminUseCases\CreateMenu\CreateMenuHandler;
use App\Content\Application\SiteMenu\AdminUseCases\Exception\MenuSlugAlreadyInUseException;
use App\Content\Application\SiteMenu\AdminUseCases\Input\SiteMenuDataDTO;
use App\Content\Application\SiteMenu\AdminUseCases\UpdateMenu\UpdateMenuHandler;
use App\Content\Domain\Entity\SiteMenu;
use App\Content\Domain\Repository\SiteMenuRepositoryInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Domain\ValueObject\Slug;
use App\Tests\Shared\Double\ConfigurableFlusher;
use App\Tests\Shared\Double\RecordingStorefrontReadCache;
use PHPUnit\Framework\TestCase;

final class MenuCacheInvalidationTest extends TestCase
{
    public function testCreateInvalidatesSiteMenusAfterTheSave(): void
    {
        $cache = new RecordingStorefrontReadCache();

        $this->create(ConfigurableFlusher::succeeding(), $cache)($this->data());

        self::assertSame([StorefrontReadCacheKey::SiteMenus], $cache->invalidated);
    }

    public function testCreateDoesNotInvalidateWhenTheFlushViolatesTheSlugConstraint(): void
    {
        $cache = new RecordingStorefrontReadCache();

        try {
            $this->create(ConfigurableFlusher::failingWithUniqueViolation(), $cache)($this->data());
            self::fail('Expected the slug conflict to be reported.');
        } catch (MenuSlugAlreadyInUseException) {
        }

        self::assertSame([], $cache->invalidated);
    }

    public function testUpdateInvalidatesSiteMenusAfterTheSave(): void
    {
        $cache = new RecordingStorefrontReadCache();

        $this->update(ConfigurableFlusher::succeeding(), $cache)(1, $this->data());

        self::assertSame([StorefrontReadCacheKey::SiteMenus], $cache->invalidated);
    }

    public function testUpdateDoesNotInvalidateWhenTheFlushViolatesTheSlugConstraint(): void
    {
        $cache = new RecordingStorefrontReadCache();

        try {
            $this->update(ConfigurableFlusher::failingWithUniqueViolation(), $cache)(1, $this->data());
            self::fail('Expected the slug conflict to be reported.');
        } catch (MenuSlugAlreadyInUseException) {
        }

        self::assertSame([], $cache->invalidated);
    }

    private function create(ConfigurableFlusher $flusher, RecordingStorefrontReadCache $cache): CreateMenuHandler
    {
        $repository = $this->createStub(SiteMenuRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn(null);

        return new CreateMenuHandler($repository, $flusher, $cache);
    }

    private function update(ConfigurableFlusher $flusher, RecordingStorefrontReadCache $cache): UpdateMenuHandler
    {
        $menu = SiteMenu::create('Old', null, true, new Slug('old-link'), 1, true, new \DateTime());
        $repository = $this->createStub(SiteMenuRepositoryInterface::class);
        $repository->method('findById')->willReturn($menu);
        $repository->method('findBySlug')->willReturn(null);

        return new UpdateMenuHandler($repository, $flusher, $cache);
    }

    private function data(): SiteMenuDataDTO
    {
        return new SiteMenuDataDTO('About', null, true, new Slug('about-us'), 1, true);
    }
}
