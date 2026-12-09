<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Domain\ValueObject\AppliedPromo;

interface PromoCodeProviderInterface
{
    public function findActive(string $code): ?AppliedPromo;
}
