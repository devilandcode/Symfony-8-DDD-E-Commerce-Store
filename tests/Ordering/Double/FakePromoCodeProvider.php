<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Application\Interface\PromoCodeProviderInterface;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\DiscountPercentage;

final class FakePromoCodeProvider implements PromoCodeProviderInterface
{
    /** @var array<string, AppliedPromo> */
    private array $promos = [];

    public function add(string $code, int $percentage, string $title = 'Promo'): self
    {
        $this->promos[mb_strtolower($code)] = AppliedPromo::create($code, $title, DiscountPercentage::of($percentage));

        return $this;
    }

    public function findActive(string $code): ?AppliedPromo
    {
        return $this->promos[mb_strtolower(trim($code))] ?? null;
    }
}
