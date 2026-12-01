<?php

declare(strict_types=1);

namespace App\Setting\Application\FrontUseCases\FindActivePromo;

use App\Setting\Application\FrontUseCases\Output\ActivePromoDTO;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\PromoSettings;

/** Returns the promo when the given code is the active store promo code, otherwise null. */
final readonly class FindActivePromoHandler
{
    public function __construct(private SettingSectionRepositoryInterface $settings)
    {
    }

    public function __invoke(string $code): ?ActivePromoDTO
    {
        $settings = $this->settings->findByKey(SettingSectionKey::PROMO)?->settings();

        if (!$settings instanceof PromoSettings || !$settings->accepts($code) || null === $settings->percentage) {
            return null;
        }

        return new ActivePromoDTO($settings->code, $settings->title, $settings->percentage);
    }
}
