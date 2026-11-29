<?php

declare(strict_types=1);

namespace App\Content\Application\Page\AdminUseCases\DeletePage;

use App\Content\Application\Page\AdminUseCases\Exception\PageNotFoundException;
use App\Content\Domain\Repository\PageRepositoryInterface;
use App\Shared\Application\FlusherInterface;

final readonly class DeletePageHandler
{
    public function __construct(
        private PageRepositoryInterface $pageRepository,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(int $id): void
    {
        $page = $this->pageRepository->findById($id) ?? throw PageNotFoundException::withId($id);
        $this->pageRepository->delete($page);
        $this->flusher->commit();
    }
}
