<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Request;

use App\Web\Application\CatalogPage\Input\PageNumber;
use Symfony\Component\Validator\Constraints as Assert;

/** HTTP shape of the favorites page query string. Only the page number is accepted. */
final class FavoritePageQueryParameters
{
    #[Assert\Positive]
    public int $page = 1;

    public function toPageNumber(): PageNumber
    {
        return new PageNumber($this->page);
    }
}
