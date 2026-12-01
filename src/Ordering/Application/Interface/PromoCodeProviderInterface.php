<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Domain\ValueObject\AppliedPromo;

/** Port to the store promo configuration (Setting context). */
interface PromoCodeProviderInterface
{
    /** Returns the promo when the code is currently valid and active, otherwise null. */
    public function findActive(string $code): ?AppliedPromo;
}
