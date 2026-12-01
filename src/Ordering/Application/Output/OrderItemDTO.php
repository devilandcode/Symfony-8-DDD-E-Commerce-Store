<?php

declare(strict_types=1);

namespace App\Ordering\Application\Output;

use App\Ordering\Domain\Entity\OrderProduct;

final readonly class OrderItemDTO
{
    public function __construct(
        public int $productId,
        public string $title,
        public string $slug,
        public int $unitPriceMinorUnits,
        public ?int $unitOldPriceMinorUnits,
        public string $currencyCode,
        public int $quantity,
        public int $lineTotalMinorUnits,
    ) {
    }

    public static function fromItem(OrderProduct $item): self
    {
        return new self(
            $item->getProductId(),
            $item->getTitle(),
            $item->getSlug(),
            $item->getUnitPrice()->getMinorUnits(),
            $item->getUnitOldPrice()?->getMinorUnits(),
            $item->getUnitPrice()->getCurrencyCode(),
            $item->getQuantity(),
            $item->getLineTotal()->getMinorUnits(),
        );
    }
}
