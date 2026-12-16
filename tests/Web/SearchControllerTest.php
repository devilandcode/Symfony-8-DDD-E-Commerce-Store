<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Application\ProductSearch\Interface\ProductSearchQueryInterface;
use App\Web\Application\ProductSearch\Output\ProductSearchHitView;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SearchControllerTest extends WebTestCase
{
    public function testSearchRendersEscapedProductCards(): void
    {
        $client = static::createClient();
        $this->replaceSearchQuery([
            new ProductSearchHitView(
                id: 1,
                title: 'Boss <b>Motion',
                slug: 'boss-motion',
                categoryTitle: 'Eau & parfum',
                image: null,
                volume: '50 ml',
                price: '140.00 USD',
            ),
        ]);

        $client->request('GET', '/search?q=Boss');

        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('w-header-search-results-list-item', $html);
        self::assertStringContainsString('Boss &lt;b&gt;Motion', $html);
        self::assertStringContainsString('Eau &amp; parfum', $html);
        self::assertStringContainsString('50 ml', $html);
        self::assertStringContainsString('140.00 USD', $html);
        self::assertStringContainsString('/product/boss-motion', $html);
        self::assertStringNotContainsString('<img ', $html);
    }

    public function testAnEmptySearchShowsAnEmptyState(): void
    {
        $client = static::createClient();
        $this->replaceSearchQuery([]);

        $client->request('GET', '/search?q=zzzz');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Nothing found', (string) $client->getResponse()->getContent());
    }

    public function testAShortQueryReturnsNoResultsMarkup(): void
    {
        $client = static::createClient();
        $query = $this->createMock(ProductSearchQueryInterface::class);
        $query->expects(self::never())->method('searchVisibleByName');
        static::getContainer()->set(ProductSearchQueryInterface::class, $query);

        $client->request('GET', '/search?q=Bos');

        self::assertResponseIsSuccessful();
        self::assertSame('', trim((string) $client->getResponse()->getContent()));
    }

    /** @param list<ProductSearchHitView> $hits */
    private function replaceSearchQuery(array $hits): void
    {
        $query = $this->createStub(ProductSearchQueryInterface::class);
        $query->method('searchVisibleByName')->willReturn($hits);
        static::getContainer()->set(ProductSearchQueryInterface::class, $query);
    }
}
