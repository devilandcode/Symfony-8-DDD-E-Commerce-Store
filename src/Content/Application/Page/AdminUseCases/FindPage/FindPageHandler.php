<?php

declare(strict_types=1);

namespace App\Content\Application\Page\AdminUseCases\FindPage;

use App\Content\Application\Page\AdminUseCases\Exception\PageNotFoundException;
use App\Content\Application\Page\AdminUseCases\Output\PageViewDTO;
use App\Content\Domain\Repository\PageRepositoryInterface;

final readonly class FindPageHandler
{
    public function __construct(private PageRepositoryInterface $pageRepository)
    {
    }

    public function __invoke(int $id): PageViewDTO
    {
        $page = $this->pageRepository->findById($id) ?? throw PageNotFoundException::withId($id);

        return PageViewDTO::fromPage($page);
    }
}
