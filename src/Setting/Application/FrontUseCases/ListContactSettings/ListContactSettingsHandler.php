<?php

declare(strict_types=1);

namespace App\Setting\Application\FrontUseCases\ListContactSettings;

use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;

final readonly class ListContactSettingsHandler
{
    public function __construct(private SettingSectionRepositoryInterface $contactSettingRepository)
    {}

    public function __invoke(): array
    {
        return $this->contactSettingRepository->getContactSetting();
    }
}
