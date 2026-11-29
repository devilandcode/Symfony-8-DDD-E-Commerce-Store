<?php

declare(strict_types=1);

namespace App\Web\Application\HomePage\Output;

use App\Content\Application\Page\FrontUseCases\Output\ViewPageDTO;

final readonly class ViewHomePageDTO
{
    public function __construct(
        public ViewPageDTO $page,
        public ViewHomePageCatalogDTO $catalog,
    ) {
    }
}
