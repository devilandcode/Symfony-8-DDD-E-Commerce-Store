<?php

declare(strict_types=1);

namespace App\Setting\Application\FrontUseCases\Output;

final readonly class ActivePromoDTO
{
    public function __construct(
        public string $code,
        public string $title,
        public int $percentage,
    ) {
    }
}
