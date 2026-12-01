<?php

declare(strict_types=1);

namespace App\Tests\Setting\Domain;

use App\Setting\Domain\ValueObject\PromoSettings;
use PHPUnit\Framework\TestCase;

final class PromoSettingsTest extends TestCase
{
    public function testAnActivePromoAcceptsItsCodeCaseInsensitivelyAndTrimmed(): void
    {
        $promo = new PromoSettings(' Autumn sale ', ' Autumn10 ', 10, true);

        self::assertSame('Autumn sale', $promo->title);
        self::assertSame('Autumn10', $promo->code);
        self::assertTrue($promo->accepts('autumn10'));
        self::assertTrue($promo->accepts('  AUTUMN10 '));
        self::assertFalse($promo->accepts('autumn'));
        self::assertFalse($promo->accepts(''));
    }

    public function testAnInactivePromoAcceptsNothing(): void
    {
        self::assertFalse((new PromoSettings('Off', 'CODE', 10, false))->accepts('CODE'));
    }

    public function testAnInactivePromoMayBeIncomplete(): void
    {
        $promo = new PromoSettings();

        self::assertSame(['title' => '', 'code' => '', 'percentage' => null, 'is_active' => false], $promo->toArray());
    }

    public function testAnActivePromoNeedsACode(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PromoSettings('Sale', '  ', 10, true);
    }

    public function testThePercentageMustBeBetweenOneAndOneHundred(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PromoSettings('Sale', 'CODE', 0, false);
    }

    public function testThePromoIsRestoredFromItsPersistedPayload(): void
    {
        $promo = PromoSettings::fromArray(['title' => 'Sale', 'code' => 'CODE', 'percentage' => '25', 'is_active' => true]);

        self::assertSame(25, $promo->percentage);
        self::assertTrue($promo->isActive);
        self::assertEquals($promo, PromoSettings::fromArray($promo->toArray()));
    }
}
