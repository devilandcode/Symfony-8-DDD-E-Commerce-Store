<?php

declare(strict_types=1);

namespace App\Tests\Web;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FavoritesPageTest extends WebTestCase
{
    public function testGuestWithNoFavoritesSeesTheEmptyCatalogPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/favorites');

        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('You have no favorite products.', $html);
        self::assertStringContainsString('href="/favorites"', $html);
        self::assertStringNotContainsString('catalog-aside-filters', $html);
        self::assertStringNotContainsString('owl-carousel', $html);
        self::assertStringNotContainsString('our recommendations', $html);
    }

    public function testInvalidPageReturnsBadRequest(): void
    {
        $client = static::createClient();
        $client->request('GET', '/favorites?page=0');

        self::assertResponseStatusCodeSame(400);
    }
}
