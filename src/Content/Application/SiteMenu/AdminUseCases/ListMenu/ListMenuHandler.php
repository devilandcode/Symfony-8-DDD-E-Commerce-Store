<?php

declare(strict_types=1);

namespace App\Content\Application\SiteMenu\AdminUseCases\ListMenu;

use App\Content\Application\SiteMenu\AdminUseCases\Output\SiteMenuViewDTO;
use App\Content\Domain\Repository\SiteMenuRepositoryInterface;

final readonly class ListMenuHandler
{
    public function __construct(private SiteMenuRepositoryInterface $siteMenuRepository)
    {}

    /**
     * @return list<SiteMenuViewDTO>
     */
    public function __invoke(): array
    {
        return array_map(SiteMenuViewDTO::fromSiteMenu(...), $this->siteMenuRepository->findAll());
    }
}
