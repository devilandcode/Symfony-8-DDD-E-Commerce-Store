<?php

declare(strict_types=1);

namespace App\Tests\Setting\Application;

use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\ValueObject\ContactsSettings;
use App\Tests\Setting\Double\InMemorySettingSectionRepository;
use PHPUnit\Framework\TestCase;

final class ListContactSettingsHandlerTest extends TestCase
{
    public function testItReturnsTypedContactsSettingsAndDefaultsWhenTheSectionIsMissing(): void
    {
        $repository = new InMemorySettingSectionRepository();
        $handler = new ListContactSettingsHandler($repository);

        self::assertEquals(new ContactsSettings(), $handler());

        $repository->sections[SettingSectionKey::CONTACTS->value] = new SettingSection(
            new ContactsSettings(email: 'shop@example.test', email_callback: 'admin@example.test'),
        );

        $settings = $handler();

        self::assertSame('shop@example.test', $settings->email);
        self::assertSame('admin@example.test', $settings->email_callback);
    }
}
