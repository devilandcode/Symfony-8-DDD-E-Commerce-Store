<?php

declare(strict_types=1);

namespace App\Content\Application\SiteMenu\AdminUseCases\UpdateMenu;

use App\Content\Application\SiteMenu\AdminUseCases\Exception\MenuSlugAlreadyInUseException;
use App\Content\Application\SiteMenu\AdminUseCases\Input\SiteMenuDataDTO;
use App\Content\Domain\Entity\SiteMenu;
use App\Content\Domain\Repository\SiteMenuRepositoryInterface;
use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Application\FlusherInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class UpdateMenuHandler
{
    public function __construct(
        private SiteMenuRepositoryInterface $siteMenuRepository,
        private FlusherInterface $flusher,
        private StorefrontReadCacheInterface $storefrontReadCache,
    ) {
    }

    public function __invoke(int $id, SiteMenuDataDTO $data): void
    {
        $siteMenu = $this->siteMenuRepository->findById($id);

        if (null === $siteMenu) {
            throw new \InvalidArgumentException(sprintf('Site menu with ID %d not found.', $id));
        }

        $parent = $this->parentFromId($data->parentId);

        $existing = $this->siteMenuRepository->findBySlug($data->slug);
        if (null !== $existing && $existing->getId() !== $siteMenu->getId()) {
            throw MenuSlugAlreadyInUseException::withSlug($data->slug->toString());
        }

        $siteMenu->update(
            $data->title,
            $parent,
            $data->hasSlug,
            $data->slug,
            $data->position,
            $data->isActive,
            new \DateTime(),
        );

        $this->siteMenuRepository->save($siteMenu);

        try {
            $this->flusher->commit();
        } catch (UniqueConstraintViolationException $exception) {
            throw MenuSlugAlreadyInUseException::withSlug($data->slug->toString(), $exception);
        }

        $this->storefrontReadCache->invalidate(StorefrontReadCacheKey::SiteMenus);
    }

    private function parentFromId(?int $parentId): ?SiteMenu
    {
        if (null === $parentId) {
            return null;
        }

        return $this->siteMenuRepository->findById($parentId)
            ?? throw new \InvalidArgumentException(sprintf('Parent site menu with ID %d was not found.', $parentId));
    }
}
