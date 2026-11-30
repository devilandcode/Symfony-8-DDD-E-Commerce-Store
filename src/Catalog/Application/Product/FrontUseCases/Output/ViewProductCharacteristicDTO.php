<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\Output;

use App\Catalog\Domain\Entity\ProductCharacteristic;

final readonly class ViewProductCharacteristicDTO
{
    public function __construct(
        public string $title,
        public ?string $measure,
        public string $value,
    ) {
    }

    public static function fromAssignment(ProductCharacteristic $assignment): self
    {
        $characteristic = $assignment->getCharacteristic();

        return new self(
            title: $characteristic->getTitle(),
            measure: $characteristic->getMeasure(),
            value: $assignment->getValue(),
        );
    }
}
