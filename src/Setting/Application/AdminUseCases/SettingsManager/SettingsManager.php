<?php

declare(strict_types=1);

namespace App\Setting\Application\AdminUseCases\SettingsManager;

use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;
use App\Shared\Application\FlusherInterface;
use App\Setting\Application\SettingsDataFactory;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\SettingsData;

final readonly class SettingsManager
{
    public function __construct(
        private SettingSectionRepositoryInterface $settings,
        private SettingsDataFactory $dataFactory,
        private FlusherInterface $flusher,
        private StorefrontReadCacheInterface $storefrontReadCache,
    ) {
    }

    public function get(SettingSectionKey $key): SettingsData
    {
        return $this->settings->findByKey($key)?->settings()
            ?? $this->dataFactory->defaultsFor($key);
    }

    public function update(SettingsData $settings): void
    {
        $section = $this->settings->findByKey($settings->sectionKey());

        if (null === $section) {
            $section = new SettingSection($settings);
        } else {
            $section->replace($settings);
        }

        $this->settings->save($section);
        $this->flusher->commit();

        if (SettingSectionKey::CONTACTS === $settings->sectionKey() || SettingSectionKey::CONTENT === $settings->sectionKey()) {
            $this->storefrontReadCache->invalidate(StorefrontReadCacheKey::Settings);
        }
    }
}
