<?php

declare(strict_types=1);

namespace App\Content\Application\Page\AdminUseCases\SavePageContent;

use App\Content\Application\Page\AdminUseCases\Exception\PageNotFoundException;
use App\Content\Domain\Entity\PageContent;
use App\Content\Domain\Repository\PageContentRepositoryInterface;
use App\Content\Domain\Repository\PageRepositoryInterface;
use App\Content\Domain\ValueObject\PageContentData;
use App\Shared\Application\FlusherInterface;

final readonly class SavePageContentHandler
{
    public function __construct(
        private PageRepositoryInterface $pageRepository,
        private PageContentRepositoryInterface $pageContentRepository,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(int $pageId, PageContentData $payload): void
    {
        $page = $this->pageRepository->findById($pageId) ?? throw PageNotFoundException::withId($pageId);
        $pageContent = $this->pageContentRepository->findByPageId($pageId);

        if (null === $pageContent) {
            $pageContent = PageContent::create($page, $payload);
        } else {
            $pageContent->update($payload);
        }

        $this->pageContentRepository->save($pageContent);
        $this->flusher->commit();
    }
}
