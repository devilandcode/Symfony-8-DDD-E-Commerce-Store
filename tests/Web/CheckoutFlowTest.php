<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Cart\Application\FrontUseCases\Output\CartProductDTO;
use App\Cart\Application\FrontUseCases\Output\PurchasableProductDTO;
use App\Cart\Application\Interface\CartProductProviderInterface;
use App\Cart\Application\Interface\PurchasableProductProviderInterface;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Content\Domain\Entity\Page;
use App\Content\Domain\Repository\PageContentRepositoryInterface;
use App\Content\Domain\Repository\PageRepositoryInterface;
use App\Customer\Domain\Entity\User;
use App\Customer\Domain\Enum\UserRoleEnum;
use App\Customer\Domain\Enum\UserStatusEnum;
use App\Customer\Domain\Repository\UserRepositoryInterface;
use App\Customer\Domain\ValueObject\Email;
use App\Customer\Domain\ValueObject\HashedPassword;
use App\Customer\Domain\ValueObject\Name;
use App\Customer\Domain\ValueObject\Surname;
use App\Customer\Infrastructure\Security\SecurityUser;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Interface\PromoCodeProviderInterface;
use App\Ordering\Application\Order\Notification\AdminOrderPlacedNotification;
use App\Ordering\Application\Order\Notification\CustomerOrderPlacedNotification;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\Repository\SettingSectionRepositoryInterface;
use App\Setting\Domain\ValueObject\ContactsSettings;
use App\Shared\Application\FlusherInterface;
use App\Shared\Domain\ValueObject\Slug;
use App\Tests\Cart\Double\CountingFlusher;
use App\Tests\Cart\Double\FakeCartProductProvider;
use App\Tests\Cart\Double\FakeProductProvider;
use App\Tests\Cart\Double\InMemoryCartRepository;
use App\Tests\Content\Double\InMemoryPageContentRepository;
use App\Tests\Content\Double\InMemoryPageRepository;
use App\Tests\Ordering\Double\FakeCatalogStock;
use App\Tests\Ordering\Double\FakePromoCodeProvider;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

/**
 * Checkout through HTTP: the Cart and Catalog sides are replaced by doubles, while the order itself is stored by the
 * real Doctrine repositories in the test database inside a transaction that is rolled back after each test.
 */
final class CheckoutFlowTest extends WebTestCase
{
    private const string CSRF_TOKEN = 'test-csrf-token';

    private KernelBrowser $client;
    private Connection $connection;
    private FakeCatalogStock $stock;
    private int $deliveryId;
    private User $customer;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();

        $this->connection = $container->get(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
        $this->deliveryId = (int) $this->connection->fetchOne("SELECT id FROM delivery WHERE name = 'HV Store'");

        $pages = new InMemoryPageRepository();
        $pages->pages[3] = Page::create('Cart', new Slug('cart'), null, null, null, null, null, 0, true, new \DateTime('2026-01-01'));
        (new \ReflectionProperty(Page::class, 'id'))->setValue($pages->pages[3], 3);
        $container->set(PageRepositoryInterface::class, $pages);
        $container->set(PageContentRepositoryInterface::class, new InMemoryPageContentRepository());
        $container->set(SettingSectionRepositoryInterface::class, new class implements SettingSectionRepositoryInterface {
            public function findByKey(SettingSectionKey $key): ?SettingSection
            {
                return SettingSectionKey::CONTACTS === $key
                    ? new SettingSection(new ContactsSettings(email: 'store@example.test', email_callback: 'admin@example.test'))
                    : null;
            }

            public function save(SettingSection $section): void
            {
            }

            public function getContactSetting(): array
            {
                return ['payload' => (new ContactsSettings())->toArray()];
            }
        });

        $container->set(CartRepositoryInterface::class, new InMemoryCartRepository());
        $container->set(FlusherInterface::class, new CountingFlusher());
        $container->set(PurchasableProductProviderInterface::class, new FakeProductProvider([
            1 => new PurchasableProductDTO(1, true, 5),
            2 => new PurchasableProductDTO(2, true, 1),
        ]));
        $container->set(CartProductProviderInterface::class, new FakeCartProductProvider([
            1 => new CartProductDTO(1, 'Perfume', 'Burberry', null, 1000, 1500, 'USD', 5),
            2 => new CartProductDTO(2, 'Cream', 'Dior', null, 550, null, 'USD', 1),
        ]));
        $this->stock = (new FakeCatalogStock())->add(1, 1000, 5, oldPriceMinorUnits: 1500)->add(2, 550, 1);
        $container->set(CatalogStockInterface::class, $this->stock);
        $container->set(PromoCodeProviderInterface::class, (new FakePromoCodeProvider())->add('TEN', 10, 'Ten percent'));

        $this->customer = User::register(
            new Name('Helen'),
            new Surname('Valery'),
            new Email('helen@example.com'),
            new HashedPassword('hashed:password'),
            UserRoleEnum::USER,
            UserStatusEnum::ACTIVE,
            new \DateTime('2026-01-01'),
        );
        (new \ReflectionProperty(User::class, 'id'))->setValue($this->customer, 42);
        $container->set(UserRepositoryInterface::class, new class($this->customer) implements UserRepositoryInterface {
            public function __construct(private readonly User $user)
            {
            }

            public function findAll(): array
            {
                return [$this->user];
            }

            public function findByEmail(Email $email): ?User
            {
                return $email->getEmail() === $this->user->getEmail()->getEmail() ? $this->user : null;
            }

            public function findById(int $id): ?User
            {
                return $id === $this->user->getId() ? $this->user : null;
            }

            public function save(User $user): void
            {
            }

            public function delete(User $user): void
            {
            }
        });

        $this->startSession();
        $this->fillCart();
    }

    protected function tearDown(): void
    {
        while ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testTheCartPageOffersTheCheckoutFormWithActivePickupPoints(): void
    {
        $crawler = $this->client->request('GET', '/cart');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('form.form-checkout'));
        self::assertSelectorTextContains('._js-checkout-delivery', 'HV Store: Zamkovaya 27');
        self::assertSelectorTextContains('._js-checkout-delivery', 'Helen Valery: Minsk National Airport, 3rd floor');
        self::assertSelectorTextContains('._js-cart-summary', '25.50 USD');
    }

    public function testAnInvalidSubmissionReturnsFieldErrors(): void
    {
        $response = $this->placeOrder([
            'firstName' => 'Jane',
            'email' => 'not-an-email',
            'comment' => 'Call me first',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Please enter your last name.', $response['errors']['lastName'][0]);
        self::assertSame('Please enter your phone number.', $response['errors']['phone'][0]);
        self::assertSame('Please enter a valid e-mail address.', $response['errors']['email'][0]);
        self::assertSame('Please choose a pickup point.', $response['errors']['pickupPoint'][0]);
        self::assertSame('Please agree to the processing of personal data.', $response['errors']['personalDataConsent'][0]);
        self::assertSame(0, $this->orderCount());
    }

    public function testAForgedCsrfTokenIsRejected(): void
    {
        $response = $this->placeOrder($this->validOrder(), 'forged');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(['Invalid CSRF token.'], $response['errors']['form']);
        self::assertSame(0, $this->orderCount());
    }

    public function testAnInvalidPromoCodeIsReturnedAsAFieldError(): void
    {
        $response = $this->placeOrder([...$this->validOrder(), 'promoCode' => 'NOPE']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['The promo code is invalid or no longer active.'], $response['errors']['promoCode']);
        self::assertSame(0, $this->orderCount());
    }

    public function testAValidOrderRedirectsToItsSuccessPageWhichOnlyThisSessionCanSee(): void
    {
        $this->sendJson('POST', '/cart/promo', ['code' => 'ten']);
        $crawler = $this->client->request('GET', '/cart');
        $response = $this->placeOrder([
            ...$this->validOrder(),
            'promoCode' => (string) $crawler->filter('input[name="promoCode"]')->attr('value'),
        ]);

        self::assertResponseIsSuccessful();
        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $messages = array_map(
            static fn (Envelope $envelope): object => $envelope->getMessage(),
            $transport->getSent(),
        );
        self::assertCount(2, $messages);
        $customerNotifications = array_values(array_filter($messages, static fn (object $message): bool => $message instanceof CustomerOrderPlacedNotification));
        $adminNotifications = array_values(array_filter($messages, static fn (object $message): bool => $message instanceof AdminOrderPlacedNotification));
        self::assertCount(1, $customerNotifications);
        self::assertCount(1, $adminNotifications);
        $customerNotification = $customerNotifications[0];
        $adminNotification = $adminNotifications[0];
        self::assertSame('jane@example.com', $customerNotification->recipientEmail);
        self::assertSame(['admin@example.test'], $adminNotification->recipientEmails);

        $location = $response['redirect'];
        self::assertMatchesRegularExpression('#^/order/success/[0-9a-f]{64}$#', $location);

        $crawler = $this->client->request('GET', $location);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $number = $crawler->filter('._js-order-number')->text();
        self::assertMatchesRegularExpression('/^HV-\d{6}-[A-Z0-9]{6}$/', $number);
        self::assertSelectorTextContains('._js-order-promo-discount', '2.55 USD');
        self::assertSelectorTextContains('._js-order-total', '22.95 USD');

        $row = $this->connection->fetchAssociative('SELECT * FROM customer_order WHERE number = ?', [$number]);
        self::assertIsArray($row);
        self::assertSame('new', $row['status']);
        self::assertSame('jane@example.com', $row['customer_email']);
        self::assertSame($this->deliveryId, (int) $row['delivery_id']);
        self::assertSame('TEN', $row['promo_code']);
        self::assertSame(2295, (int) $row['total_minor']);
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM order_product WHERE order_id = ?', [$row['id']]));
        self::assertSame([1 => 3, 2 => 0], $this->stock->stock);

        $this->client->request('GET', '/cart');
        self::assertSelectorExists('._js-cart-empty:not(.hidden)');

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', $location);
        self::assertResponseStatusCodeSame(404);
    }

    public function testASignedInCustomerGetsAPrefilledFormAndTheOrderIsLinkedToTheAccount(): void
    {
        $this->startSession(SecurityUser::fromDomainUser($this->customer));
        $this->fillCart();

        $crawler = $this->client->request('GET', '/cart');

        self::assertSame('Helen', $crawler->filter('input[name="firstName"]')->attr('value'));
        self::assertSame('Valery', $crawler->filter('input[name="lastName"]')->attr('value'));
        self::assertSame('helen@example.com', $crawler->filter('input[name="email"]')->attr('value'));
        self::assertSame('', $crawler->filter('input[name="phone"]')->attr('value'));

        $this->placeOrder([
            'firstName' => 'Helen',
            'lastName' => 'Valery',
            'phone' => '+375 29 765-43-21',
            'email' => 'helen@example.com',
            'pickupPoint' => (string) $this->deliveryId,
            'personalDataConsent' => 'on',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(42, (int) $this->connection->fetchOne("SELECT customer_id FROM customer_order WHERE customer_email = 'helen@example.com'"));
    }

    public function testAnUnknownSuccessTokenIsNotFound(): void
    {
        $this->client->request('GET', '/order/success/'.str_repeat('a', 64));

        self::assertResponseStatusCodeSame(404);
    }

    public function testThePromoEndpointAppliesAValidCodeAndRejectsAnInvalidOne(): void
    {
        $applied = $this->sendJson('POST', '/cart/promo', ['code' => ' ten ']);
        self::assertResponseIsSuccessful();
        self::assertTrue($applied['promoApplied']);
        self::assertStringContainsString('Promo code discount (10%)', $applied['summaryHtml']);
        self::assertStringContainsString('22.95 USD', $applied['summaryHtml']);
        self::assertStringNotContainsString('name="', $applied['summaryHtml']);

        // The applied code survives quantity changes: the refreshed summary is recalculated with it.
        $updated = $this->sendJson('PATCH', '/cart/update', ['productId' => 1, 'quantity' => 1]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Promo code discount (10%)', $updated['summaryHtml']);
        self::assertStringContainsString('13.95 USD', $updated['summaryHtml']);

        $rejected = $this->sendJson('POST', '/cart/promo', ['code' => 'NOPE']);
        self::assertResponseStatusCodeSame(422);
        self::assertFalse($rejected['promoApplied']);
        self::assertSame('The promo code is invalid or no longer active.', $rejected['message']);
        self::assertStringNotContainsString('Promo code discount', $rejected['summaryHtml']);
    }

    public function testThePromoEndpointRequiresTheCsrfHeader(): void
    {
        $this->sendJson('POST', '/cart/promo', ['code' => 'TEN'], 'wrong');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheAdminOrdersSectionRequiresAnAdministrator(): void
    {
        $this->client->request('GET', '/admin/orders');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    private function startSession(?SecurityUser $user = null): void
    {
        $session = static::getContainer()->get('session.factory')->createSession();
        $session->set('_csrf/app', self::CSRF_TOKEN);
        if (null !== $user) {
            $session->set('_security_main', serialize(new PostAuthenticationToken($user, 'main', $user->getRoles())));
        }
        $session->save();
        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    private function fillCart(): void
    {
        $this->sendJson('POST', '/cart/add', ['productId' => 1, 'quantity' => 2]);
        $this->sendJson('POST', '/cart/add', ['productId' => 2, 'quantity' => 1]);
    }

    /**
     * @param array<string, string> $payload
     *
     * @return array<string, mixed>
     */
    private function placeOrder(array $payload, string $csrfToken = self::CSRF_TOKEN): array
    {
        $this->client->request('POST', '/checkout', $payload, server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ]);

        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, string>
     */
    private function validOrder(): array
    {
        return [
            'firstName' => 'Jane',
            'lastName' => 'Doe',
            'phone' => '+375 29 123-45-67',
            'email' => 'Jane@Example.com',
            'pickupPoint' => (string) $this->deliveryId,
            'personalDataConsent' => 'on',
        ];
    }

    private function orderCount(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM customer_order');
    }

    /** @param array<string, mixed> $payload */
    private function sendJson(string $method, string $url, array $payload, string $csrfToken = self::CSRF_TOKEN): array
    {
        $this->client->request($method, $url, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], content: json_encode($payload, \JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }
}
