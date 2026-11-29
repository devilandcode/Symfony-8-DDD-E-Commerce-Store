<?php

declare(strict_types=1);

namespace App\Content\Application\Page\AdminUseCases\FindPageContent;

use App\Content\Application\Page\AdminUseCases\Exception\PageNotFoundException;
use App\Content\Application\Page\AdminUseCases\Output\PageContentEditorDTO;
use App\Content\Domain\Repository\PageContentRepositoryInterface;
use App\Content\Domain\Repository\PageRepositoryInterface;

final readonly class FindPageContentHandler
{
    public function __construct(
        private PageRepositoryInterface $pageRepository,
        private PageContentRepositoryInterface $pageContentRepository,
    ) {
    }

    public function __invoke(int $pageId): PageContentEditorDTO
    {
        $page = $this->pageRepository->findById($pageId) ?? throw PageNotFoundException::withId($pageId);
        $pageContent = $this->pageContentRepository->findByPageId($pageId);

        return new PageContentEditorDTO(
            $page->getTitle(),
            $page->getSlug()->toString(),
            $pageContent?->payload()->toArray() ?? [],
        );
    }
}
