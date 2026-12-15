<?php

declare(strict_types=1);

namespace App\Content\Application\SiteMenu\AdminUseCases\DeleteMenu;

use App\Content\Domain\Repository\SiteMenuRepositoryInterface;
use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Application\FlusherInterface;

final readonly class DeleteMenuHandler
{
    public function __construct(
        private SiteMenuRepositoryInterface $siteMenuRepository,
        private FlusherInterface $flusher,
        private StorefrontReadCacheInterface $storefrontReadCache,
    ) {
    }

    public function __invoke(int $id): void
    {
        $menu = $this->siteMenuRepository->findById($id);

        if (!$menu) {
            throw new \InvalidArgumentException(sprintf('Menu with ID %d not found.', $id));
        }

        $this->siteMenuRepository->delete($menu);
        $this->flusher->commit();
        $this->storefrontReadCache->invalidate(StorefrontReadCacheKey::SiteMenus);
    }
}
