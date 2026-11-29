<?php

declare(strict_types=1);

namespace App\Setting\Domain\Repository;

use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;

interface SettingSectionRepositoryInterface
{
    public function findByKey(SettingSectionKey $key): ?SettingSection;

    public function save(SettingSection $section): void;

    public function getContactSetting(): array;
}
