<?php

declare(strict_types=1);

namespace App\Setting\Application\FrontUseCases\ListContentSetting;

use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContentSettings;

final readonly class ListContentSettingHandler
{
    public function __construct(private SettingSectionRepositoryInterface $contentSettingRepository)
    {}

    public function __invoke(): ContentSettings
    {
        $section = $this->contentSettingRepository->findByKey(SettingSectionKey::CONTENT);

        return ContentSettings::fromArray($section?->getPayload() ?? []);
    }
}
