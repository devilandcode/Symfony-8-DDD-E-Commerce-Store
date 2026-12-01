<?php

declare(strict_types=1);

namespace App\Tests\Setting\Application;

use App\Setting\Application\FrontUseCases\FindActivePromo\FindActivePromoHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\ValueObject\PromoSettings;
use App\Tests\Setting\Double\InMemorySettingSectionRepository;
use PHPUnit\Framework\TestCase;

final class FindActivePromoHandlerTest extends TestCase
{
    public function testTheActivePromoIsFoundByItsCode(): void
    {
        $promo = $this->handler(new PromoSettings('Autumn sale', 'Autumn10', 10, true))(' autumn10 ');

        self::assertNotNull($promo);
        self::assertSame('Autumn10', $promo->code);
        self::assertSame('Autumn sale', $promo->title);
        self::assertSame(10, $promo->percentage);
    }

    public function testAWrongCodeOrAnInactivePromoFindsNothing(): void
    {
        self::assertNull($this->handler(new PromoSettings('Autumn sale', 'Autumn10', 10, true))('winter'));
        self::assertNull($this->handler(new PromoSettings('Autumn sale', 'Autumn10', 10, false))('Autumn10'));
    }

    public function testAMissingPromoSectionFindsNothing(): void
    {
        self::assertNull((new FindActivePromoHandler(new InMemorySettingSectionRepository()))('Autumn10'));
    }

    private function handler(PromoSettings $settings): FindActivePromoHandler
    {
        $repository = new InMemorySettingSectionRepository();
        $repository->save(new SettingSection($settings));

        return new FindActivePromoHandler($repository);
    }
}
