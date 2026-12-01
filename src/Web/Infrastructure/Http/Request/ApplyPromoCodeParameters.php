<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** HTTP shape of the "apply promo code" JSON payload. An empty code removes the applied promo. */
final readonly class ApplyPromoCodeParameters
{
    public function __construct(
        #[Assert\Length(max: 64)]
        public string $code = '',
    ) {
    }
}
