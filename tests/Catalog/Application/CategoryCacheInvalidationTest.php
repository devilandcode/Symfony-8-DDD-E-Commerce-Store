<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Application;

use App\Catalog\Application\Category\AdminUseCases\CreateCategory\CreateCategoryHandler;
use App\Catalog\Application\Category\AdminUseCases\Exception\CategorySlugAlreadyInUseException;
use App\Catalog\Application\Category\AdminUseCases\Input\CategoryDataDTO;
use App\Catalog\Application\Category\AdminUseCases\SyncCategoryCharacteristics;
use App\Catalog\Application\Category\AdminUseCases\UpdateCategory\UpdateCategoryHandler;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Repository\CategoryRepositoryInterface;
use App\Catalog\Domain\Repository\CharacteristicRepositoryInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Domain\ValueObject\Slug;
use App\Tests\Shared\Double\ConfigurableFlusher;
use App\Tests\Shared\Double\RecordingStorefrontReadCache;
use PHPUnit\Framework\TestCase;

final class CategoryCacheInvalidationTest extends TestCase
{
    public function testCreateInvalidatesMenuCategoriesAfterTheSave(): void
    {
        $cache = new RecordingStorefrontReadCache();

        $this->create(ConfigurableFlusher::succeeding(), $cache)($this->data());

        self::assertSame([StorefrontReadCacheKey::MenuCategories], $cache->invalidated);
    }

    public function testCreateDoesNotInvalidateWhenTheFlushViolatesTheSlugConstraint(): void
    {
        $cache = new RecordingStorefrontReadCache();

        try {
            $this->create(ConfigurableFlusher::failingWithUniqueViolation(), $cache)($this->data());
            self::fail('Expected the slug conflict to be reported.');
        } catch (CategorySlugAlreadyInUseException) {
        }

        self::assertSame([], $cache->invalidated);
    }

    public function testUpdateInvalidatesMenuCategoriesAfterTheSave(): void
    {
        $cache = new RecordingStorefrontReadCache();

        $this->update(ConfigurableFlusher::succeeding(), $cache)(1, $this->data());

        self::assertSame([StorefrontReadCacheKey::MenuCategories], $cache->invalidated);
    }

    public function testUpdateDoesNotInvalidateWhenTheFlushViolatesTheSlugConstraint(): void
    {
        $cache = new RecordingStorefrontReadCache();

        try {
            $this->update(ConfigurableFlusher::failingWithUniqueViolation(), $cache)(1, $this->data());
            self::fail('Expected the slug conflict to be reported.');
        } catch (CategorySlugAlreadyInUseException) {
        }

        self::assertSame([], $cache->invalidated);
    }

    private function create(ConfigurableFlusher $flusher, RecordingStorefrontReadCache $cache): CreateCategoryHandler
    {
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn(null);

        return new CreateCategoryHandler($repository, $this->sync(), $flusher, $cache);
    }

    private function update(ConfigurableFlusher $flusher, RecordingStorefrontReadCache $cache): UpdateCategoryHandler
    {
        $category = Category::create('Old', new Slug('old-cat'), null, null, 0, null, null, null, null, 0, true, new \DateTime());
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('findById')->willReturn($category);
        $repository->method('findBySlug')->willReturn(null);

        return new UpdateCategoryHandler($repository, $this->sync(), $flusher, $cache);
    }

    private function sync(): SyncCategoryCharacteristics
    {
        return new SyncCategoryCharacteristics($this->createStub(CharacteristicRepositoryInterface::class));
    }

    private function data(): CategoryDataDTO
    {
        return new CategoryDataDTO('Perfumery', new Slug('perfumery'), null, null, 0, null, null, null, null, 1, true);
    }
}
