<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Application\CatalogPage\Input\CatalogPageFilters;
use PHPUnit\Framework\TestCase;

final class CatalogPageFiltersTest extends TestCase
{
    public function testItRejectsNonPositiveIds(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CatalogPageFilters(brandIds: [0]);
    }

    public function testItRejectsEmptyCharacteristicValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CatalogPageFilters(characteristicValues: [4 => ['']]);
    }

    public function testItKeepsValidFilters(): void
    {
        $filters = new CatalogPageFilters([3], [9], [11 => ['Spray']], 1500, 9000);

        self::assertSame([3], $filters->categoryIds);
        self::assertSame([9], $filters->brandIds);
        self::assertSame([11 => ['Spray']], $filters->characteristicValues);
        self::assertSame(1500, $filters->minimumPriceMinor);
        self::assertSame(9000, $filters->maximumPriceMinor);
    }

    public function testItRejectsANegativePrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CatalogPageFilters(minimumPriceMinor: -1);
    }

    public function testItRejectsAnInvertedPriceRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CatalogPageFilters(minimumPriceMinor: 9000, maximumPriceMinor: 1500);
    }
}
