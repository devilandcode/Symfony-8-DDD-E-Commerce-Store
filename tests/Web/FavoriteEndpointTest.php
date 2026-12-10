<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Favorite\Application\FrontUseCases\Output\FavoritableProductDTO;
use App\Favorite\Application\Interface\FavoritableProductProviderInterface;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;
use App\Shared\Application\TransactionInterface;
use App\Tests\Favorite\Double\FakeProductProvider;
use App\Tests\Favorite\Double\InMemoryFavoriteRepository;
use App\Tests\Ordering\Double\ImmediateTransaction;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class FavoriteEndpointTest extends WebTestCase
{
    private const string CSRF_TOKEN = 'test-csrf-token';

    private KernelBrowser $client;
    private InMemoryFavoriteRepository $favorites;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();

        $this->favorites = new InMemoryFavoriteRepository();
        $container->set(FavoriteRepositoryInterface::class, $this->favorites);
        $container->set(TransactionInterface::class, new ImmediateTransaction());
        $container->set(FavoritableProductProviderInterface::class, new FakeProductProvider([
            1 => new FavoritableProductDTO(1, true),
            2 => new FavoritableProductDTO(2, false),
        ]));

        $session = $container->get('session.factory')->createSession();
        $session->set('_csrf/app', self::CSRF_TOKEN);
        $session->save();
        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    public function testAddsProductAndReturnsFavoriteCount(): void
    {
        $response = $this->send('POST', '/favorite/add', ['productId' => 1]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['success' => true, 'favoriteCount' => 1, 'productId' => 1], $response);
        self::assertCount(1, $this->favorites->all());
    }

    public function testRepeatedAddKeepsASingleItem(): void
    {
        $this->send('POST', '/favorite/add', ['productId' => 1]);
        $response = $this->send('POST', '/favorite/add', ['productId' => 1]);

        self::assertSame(1, $response['favoriteCount']);
        self::assertCount(1, $this->favorites->all()[0]->getItems());
    }

    public function testRemoveLowersTheCount(): void
    {
        $this->send('POST', '/favorite/add', ['productId' => 1]);
        $response = $this->send('DELETE', '/favorite/remove', ['productId' => 1]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(0, $response['favoriteCount']);
        self::assertSame(1, $response['productId']);
        self::assertTrue($this->favorites->all()[0]->isEmpty());
    }

    public function testRejectsMissingCsrfToken(): void
    {
        $response = $this->send('POST', '/favorite/add', ['productId' => 1], csrfToken: '');

        self::assertResponseStatusCodeSame(403);
        self::assertFalse($response['success']);
        self::assertSame([], $this->favorites->all());
    }

    public function testUnknownProductReturnsNotFound(): void
    {
        $this->send('POST', '/favorite/add', ['productId' => 404]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testHiddenProductReturnsConflict(): void
    {
        $this->send('POST', '/favorite/add', ['productId' => 2]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testRemovingAMissingProductReturnsNotFound(): void
    {
        $this->send('DELETE', '/favorite/remove', ['productId' => 1]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testInvalidPayloadReturnsUnprocessableEntity(): void
    {
        $this->send('POST', '/favorite/add', ['productId' => 0]);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function send(string $method, string $uri, array $payload, string $csrfToken = self::CSRF_TOKEN): array
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], content: json_encode($payload, JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }
}
