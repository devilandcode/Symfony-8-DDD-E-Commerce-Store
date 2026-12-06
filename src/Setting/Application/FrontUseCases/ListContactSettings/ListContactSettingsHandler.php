<?php

declare(strict_types=1);

namespace App\Setting\Application\FrontUseCases\ListContactSettings;

use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContactsSettings;

final readonly class ListContactSettingsHandler
{
    public function __construct(private SettingSectionRepositoryInterface $contactSettingRepository)
    {}

    public function __invoke(): ContactsSettings
    {
        $section = $this->contactSettingRepository->findByKey(SettingSectionKey::CONTACTS);
        if (null === $section) {
            return new ContactsSettings();
        }

        $settings = $section->settings();
        if (!$settings instanceof ContactsSettings) {
            throw new \LogicException('The contacts settings section contains unexpected data.');
        }

        return $settings;
    }
}
