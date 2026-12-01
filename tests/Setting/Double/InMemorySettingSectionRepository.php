<?php

declare(strict_types=1);

namespace App\Tests\Setting\Double;

use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;

final class InMemorySettingSectionRepository implements SettingSectionRepositoryInterface
{
    /** @var array<string, SettingSection> */
    public array $sections = [];

    public function findByKey(SettingSectionKey $key): ?SettingSection
    {
        return $this->sections[$key->value] ?? null;
    }

    public function save(SettingSection $section): void
    {
        $this->sections[$section->getKey()->value] = $section;
    }

    public function getContactSetting(): array
    {
        return ['payload' => $this->sections[SettingSectionKey::CONTACTS->value]?->getPayload() ?? []];
    }
}
