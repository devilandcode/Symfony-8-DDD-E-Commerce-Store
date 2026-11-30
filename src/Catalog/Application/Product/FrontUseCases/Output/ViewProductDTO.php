<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Output;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Entity\ProductCharacteristic;

/** Storefront view of one product. Money is expressed in integer minor units. */
final readonly class ViewProductDTO
{
    /**
     * @param list<string> $images main image first, then the additional images
     * @param list<ViewProductCharacteristicDTO> $characteristics
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public ?string $h1,
        public ?string $description,
        public string $brandTitle,
        public ViewProductCategoryDTO $category,
        public int $priceMinorUnits,
        public ?int $oldPriceMinorUnits,
        public string $currencyCode,
        public int $availableUnits,
        public bool $isNew,
        public bool $isHit,
        public array $images,
        public array $characteristics,
        public ?string $seo_title,
        public ?string $seo_description,
    ) {
    }

    public static function fromProduct(Product $product): self
    {
        $assignments = $product->getActiveCharacteristicAssignments();
        usort(
            $assignments,
            static fn (ProductCharacteristic $first, ProductCharacteristic $second): int => [$first->getCharacteristic()->getPos(), $first->getCharacteristic()->getTitle()]
                <=> [$second->getCharacteristic()->getPos(), $second->getCharacteristic()->getTitle()],
        );

        return new self(
            id: (int) $product->getId(),
            title: $product->getTitle(),
            slug: $product->getSlug()->toString(),
            h1: $product->getH1(),
            description: $product->getDescription(),
            brandTitle: $product->getBrand()->getTitle(),
            category: ViewProductCategoryDTO::fromCategory($product->getCategory()),
            priceMinorUnits: $product->getPrice()->getMinorUnits(),
            oldPriceMinorUnits: $product->getOldPrice()?->getMinorUnits(),
            currencyCode: $product->getPrice()->getCurrencyCode(),
            availableUnits: $product->getBalance()->getUnits(),
            isNew: $product->isNew(),
            isHit: $product->isHit(),
            images: self::images($product),
            characteristics: array_map(ViewProductCharacteristicDTO::fromAssignment(...), $assignments),
            seo_title: $product->getSeoTitle(),
            seo_description: $product->getSeoDescription(),
        );
    }

    public function isInStock(): bool
    {
        return $this->availableUnits > 0;
    }

    /** Whole-percent discount of the old price versus the current price, when an old price exists. */
    public function discountPercent(): ?int
    {
        if (null === $this->oldPriceMinorUnits || $this->oldPriceMinorUnits <= $this->priceMinorUnits) {
            return null;
        }

        return intdiv(($this->oldPriceMinorUnits - $this->priceMinorUnits) * 100, $this->oldPriceMinorUnits);
    }

    /** @return list<string> */
    private static function images(Product $product): array
    {
        $images = [];
        foreach ([$product->getImage(), ...($product->getAdditionalImages() ?? [])] as $image) {
            if (\is_string($image) && '' !== $image && !\in_array($image, $images, true)) {
                $images[] = $image;
            }
        }

        return $images;
    }
}
