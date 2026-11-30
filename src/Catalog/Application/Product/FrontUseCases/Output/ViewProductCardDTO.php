<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Output;

use App\Catalog\Domain\Entity\Product;

/** Short product summary for product cards. Money is expressed in integer minor units. */
final readonly class ViewProductCardDTO
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $brandTitle,
        public ?string $image,
        public int $priceMinorUnits,
        public ?int $oldPriceMinorUnits,
        public string $currencyCode,
        public bool $isNew,
        public bool $isHit,
    ) {
    }

    public static function fromProduct(Product $product): self
    {
        return new self(
            id: (int) $product->getId(),
            title: $product->getTitle(),
            slug: $product->getSlug()->toString(),
            brandTitle: $product->getBrand()->getTitle(),
            image: $product->getImage(),
            priceMinorUnits: $product->getPrice()->getMinorUnits(),
            oldPriceMinorUnits: $product->getOldPrice()?->getMinorUnits(),
            currencyCode: $product->getPrice()->getCurrencyCode(),
            isNew: $product->isNew(),
            isHit: $product->isHit(),
        );
    }
}
