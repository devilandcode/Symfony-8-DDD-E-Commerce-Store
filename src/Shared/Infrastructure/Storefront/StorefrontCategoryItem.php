<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Storefront;

use App\Shared\Domain\ValueObject\Slug;

final readonly class StorefrontCategoryItem
{
    /**
     * @param list<self> $children
     */
    public function __construct(
        public string $title,
        public Slug $slug,
        public array $children,
    ) {
    }
}
