<?php

declare(strict_types=1);

namespace App\Content\Domain\Repository;

use App\Content\Domain\Entity\PageContent;

interface PageContentRepositoryInterface
{
    public function findByPageId(int $pageId): ?PageContent;

    public function save(PageContent $pageContent): void;
}
