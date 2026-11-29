<?php

declare(strict_types=1);

namespace App\Web\Application\HomePage\Handler;

use App\ContentManagement\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Shared\Domain\ValueObject\Slug;
use App\Web\Application\HomePage\Output\ViewHomePageDTO;

final readonly class GetHomePageHandler
{
    public function __construct(
        private FindPageBySlugHandler $findPageBySlug,
        private GetHomePageCatalogHandler $getHomePageCatalog,
    ) {
    }

    public function __invoke(): ViewHomePageDTO
    {
        return new ViewHomePageDTO(
            page: ($this->findPageBySlug)(new Slug('home')),
            catalog: ($this->getHomePageCatalog)(),
        );
    }
}
