<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Application\HomePage\Handler\GetHomePageCatalogHandler;
use App\Web\Application\HomePage\Interface\HomePageCatalogQueryInterface;
use App\Web\Application\HomePage\Output\HomePageBrandView;
use App\Web\Application\HomePage\Output\HomePageProductView;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContentSettings;
use PHPUnit\Framework\TestCase;

final class GetHomePageCatalogHandlerTest extends TestCase
{
    public function testItUsesConfiguredLimitsToLoadHomepageCatalogData(): void
    {
        $newProducts = [
            new HomePageProductView(1, 'New', 'Brand', null, '10.00 EUR', null, true, false, 'new'),
        ];
        $hitProducts = [
            new HomePageProductView(2, 'Hit', 'Brand', null, '20.00 EUR', null, false, true, 'hit'),
        ];
        $brands = [new HomePageBrandView('Brand')];

        $settingsRepository = $this->createMock(SettingSectionRepositoryInterface::class);
        $settingsRepository->expects(self::once())
            ->method('findByKey')
            ->with(SettingSectionKey::CONTENT)
            ->willReturn(new SettingSection(new ContentSettings(productsCount: '8', brandsCount: '3')));

        $catalogQuery = $this->createMock(HomePageCatalogQueryInterface::class);
        $catalogQuery->expects(self::once())->method('findNewProducts')->with(8)->willReturn($newProducts);
        $catalogQuery->expects(self::once())->method('findHitProducts')->with(8)->willReturn($hitProducts);
        $catalogQuery->expects(self::once())->method('findPopularBrands')->with(3)->willReturn($brands);

        $handler = new GetHomePageCatalogHandler(
            new ListContentSettingHandler($settingsRepository),
            $catalogQuery,
        );

        $catalog = $handler();

        self::assertSame($newProducts, $catalog->newProducts);
        self::assertSame($hitProducts, $catalog->hitProducts);
        self::assertSame($brands, $catalog->brands);
    }
}
