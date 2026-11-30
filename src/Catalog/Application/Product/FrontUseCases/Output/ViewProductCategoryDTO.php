<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Output;

use App\Catalog\Domain\Entity\Category;

final readonly class ViewProductCategoryDTO
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public ?string $parentSlug,
        public ?string $parentTitle,
        public ?int $parentId,
    ) {
    }

    public static function fromCategory(Category $category): self
    {
        $parent = $category->getParent();

        return new self(
            id: (int) $category->getId(),
            title: $category->getTitle(),
            slug: $category->getSlug()->toString(),
            parentSlug: $parent?->getSlug()->toString(),
            parentTitle: $parent?->getTitle(),
            parentId: $parent?->getId(),
        );
    }
}
