<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Application\ProductSearch\Handler\SearchProductsByNameHandler;
use App\Web\Application\ProductSearch\Interface\ProductSearchQueryInterface;
use App\Web\Application\ProductSearch\Output\ProductSearchHitView;
use PHPUnit\Framework\TestCase;

final class SearchProductsByNameHandlerTest extends TestCase
{
    public function testAQueryOfThreeCharactersOrFewerDoesNotSearch(): void
    {
        $query = $this->createMock(ProductSearchQueryInterface::class);
        $query->expects(self::never())->method('searchVisibleByName');

        $result = (new SearchProductsByNameHandler($query))('  bos ');

        self::assertFalse($result->wasSearched);
        self::assertSame([], $result->products);
    }

    public function testALongQueryIsTruncatedToOneHundredCharacters(): void
    {
        $query = $this->createMock(ProductSearchQueryInterface::class);
        $query->expects(self::once())
            ->method('searchVisibleByName')
            ->with(str_repeat('a', SearchProductsByNameHandler::MAX_QUERY_LENGTH), SearchProductsByNameHandler::RESULT_LIMIT)
            ->willReturn([]);

        $result = (new SearchProductsByNameHandler($query))(str_repeat('a', 150));

        self::assertTrue($result->wasSearched);
        self::assertSame([], $result->products);
    }

    public function testANameQueryReturnsAtMostEightVisibleHits(): void
    {
        $hit = new ProductSearchHitView(1, 'Boss', 'boss', 'Perfume', null, '50 ml', '140.00 USD');
        $query = $this->createMock(ProductSearchQueryInterface::class);
        $query->expects(self::once())
            ->method('searchVisibleByName')
            ->with('Boss', SearchProductsByNameHandler::RESULT_LIMIT)
            ->willReturn([$hit]);

        $result = (new SearchProductsByNameHandler($query))('  Boss  ');

        self::assertTrue($result->wasSearched);
        self::assertSame([$hit], $result->products);
    }
}
