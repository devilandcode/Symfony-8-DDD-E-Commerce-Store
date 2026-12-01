<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Setting;

use App\Ordering\Application\Interface\PromoCodeProviderInterface;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\DiscountPercentage;
use App\Setting\Application\FrontUseCases\FindActivePromo\FindActivePromoHandler;

final readonly class SettingPromoCodeProvider implements PromoCodeProviderInterface
{
    public function __construct(private FindActivePromoHandler $findActivePromo)
    {
    }

    public function findActive(string $code): ?AppliedPromo
    {
        $promo = ($this->findActivePromo)($code);

        return null === $promo
            ? null
            : AppliedPromo::create($promo->code, $promo->title, DiscountPercentage::of($promo->percentage));
    }
}
