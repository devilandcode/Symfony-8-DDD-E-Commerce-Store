<?php

declare(strict_types=1);

namespace App\Setting\Application;

use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\ValueObject\ContactsSettings;
use App\Setting\Domain\ValueObject\ContentSettings;
use App\Setting\Domain\ValueObject\MetricsSettings;
use App\Setting\Domain\ValueObject\PromoSettings;
use App\Setting\Domain\ValueObject\SettingsData;

final class SettingsDataFactory
{
    public function defaultsFor(SettingSectionKey $key): SettingsData
    {
        return match ($key) {
            SettingSectionKey::CONTACTS => new ContactsSettings(),
            SettingSectionKey::CONTENT => new ContentSettings(),
            SettingSectionKey::METRICS => new MetricsSettings(),
            SettingSectionKey::PROMO => new PromoSettings(),
        };
    }

    public function fromArray(SettingSectionKey $key, array $data): SettingsData
    {
        return match ($key) {
            SettingSectionKey::CONTACTS => ContactsSettings::fromArray($data),
            SettingSectionKey::CONTENT => ContentSettings::fromArray($data),
            SettingSectionKey::METRICS => MetricsSettings::fromArray($data),
            SettingSectionKey::PROMO => PromoSettings::fromArray($data),
        };
    }
}
