<?php

declare(strict_types=1);

namespace App\Setting\Domain\ValueObject;

use App\Setting\Domain\Enum\SettingSectionKey;

interface SettingsData
{
    public function sectionKey(): SettingSectionKey;

    /**
     * @return array<string, string|int|bool|null>
     */
    public function toArray(): array;
}
