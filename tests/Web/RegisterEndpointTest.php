<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Customer\Domain\Entity\User;
use App\Customer\Domain\Enum\UserRoleEnum;
use App\Customer\Domain\Enum\UserStatusEnum;
use App\Customer\Domain\Repository\UserRepositoryInterface;
use App\Customer\Domain\ValueObject\Email;
use App\Customer\Domain\ValueObject\HashedPassword;
use App\Customer\Domain\ValueObject\Name;
use App\Customer\Domain\ValueObject\Surname;
use App\Shared\Application\FlusherInterface;
use App\Tests\Cart\Double\CountingFlusher;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class RegisterEndpointTest extends WebTestCase
{
    private const string CSRF_TOKEN = 'test-csrf-token';

    private KernelBrowser $client;

    private RegisterEndpointUserRepository $users;

    private CountingFlusher $flusher;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $container = static::getContainer();

        $this->users = new RegisterEndpointUserRepository();
        $this->flusher = new CountingFlusher();
        $container->set(UserRepositoryInterface::class, $this->users);
        $container->set(FlusherInterface::class, $this->flusher);

        $session = $container->get('session.factory')->createSession();
        $session->set('_csrf/app', self::CSRF_TOKEN);
        $session->save();
        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    public function testSuccessfulRegistrationRedirectsToLoginAndSavesAnActiveUser(): void
    {
        $response = $this->post([
            'name' => '  Alice  ',
            'surname' => ' Smith ',
            'email' => 'ALICE@example.com',
            'phone' => '+375 29 123-45-67',
            'password' => 'password123',
            'passwordRepeat' => 'password123',
            'agree' => 'on',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame(['redirect' => '/login'], $response);
        self::assertCount(1, $this->users->saved);
        self::assertSame('Alice', $this->users->saved[0]->getName()->getName());
        self::assertSame('Smith', $this->users->saved[0]->getSurname()->getSurname());
        self::assertSame('alice@example.com', $this->users->saved[0]->getEmail()->getEmail());
        self::assertSame('+375 29 123-45-67', $this->users->saved[0]->getPhone());
        self::assertSame(UserRoleEnum::USER, $this->users->saved[0]->getRole());
        self::assertSame(UserStatusEnum::ACTIVE, $this->users->saved[0]->getStatus());
        self::assertSame(1, $this->flusher->commits);
    }

    public function testValidationFailureReturnsFieldErrors(): void
    {
        $response = $this->post([
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'password123',
            'passwordRepeat' => 'different',
            'agree' => '',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('Please enter your name.', $response['errors']['name'][0]);
        self::assertSame('Please enter a valid e-mail address.', $response['errors']['email'][0]);
        self::assertSame('Please repeat the same password.', $response['errors']['passwordRepeat'][0]);
        self::assertSame('Please agree to the processing of personal data.', $response['errors']['agree'][0]);
        self::assertSame([], $this->users->saved);
        self::assertSame(0, $this->flusher->commits);
    }

    public function testDuplicateEmailReturnsConflict(): void
    {
        $this->users->save($this->existingUser('taken@example.com'));

        $response = $this->post($this->validPayload('taken@example.com'));

        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
        self::assertSame(
            ['A user with email "taken@example.com" already exists.'],
            $response['errors']['email'],
        );
        self::assertSame(0, $this->flusher->commits);
    }

    public function testDomainValidationFailureIsMappedOutsideTheController(): void
    {
        $response = $this->post($this->validPayload('alice@example.com', name: '   '));

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame(['Name cannot be empty.'], $response['errors']['form']);
        self::assertSame([], $this->users->saved);
    }

    public function testMissingCsrfTokenIsRejected(): void
    {
        $response = $this->post($this->validPayload('alice@example.com'), csrfToken: '');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertSame(['Invalid CSRF token.'], $response['errors']['form']);
        self::assertSame([], $this->users->saved);
    }

    /**
     * @param array<string, string> $payload
     *
     * @return array<string, mixed>
     */
    private function post(array $payload, string $csrfToken = self::CSRF_TOKEN): array
    {
        $this->client->request('POST', '/register', $payload, server: [
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ]);

        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(string $email, string $name = 'Alice'): array
    {
        return [
            'name' => $name,
            'surname' => 'Smith',
            'email' => $email,
            'phone' => '',
            'password' => 'password123',
            'passwordRepeat' => 'password123',
            'agree' => 'on',
        ];
    }

    private function existingUser(string $email): User
    {
        return User::register(
            new Name('Existing'),
            new Surname(),
            new Email($email),
            new HashedPassword('hashed:existing-password'),
            UserRoleEnum::USER,
            UserStatusEnum::ACTIVE,
            new \DateTime(),
        );
    }
}

final class RegisterEndpointUserRepository implements UserRepositoryInterface
{
    /** @var list<User> */
    public array $saved = [];

    public function findAll(): array
    {
        return $this->saved;
    }

    public function findByEmail(Email $email): ?User
    {
        foreach ($this->saved as $user) {
            if ($user->getEmail()->getEmail() === $email->getEmail()) {
                return $user;
            }
        }

        return null;
    }

    public function findById(int $id): ?User
    {
        return null;
    }

    public function save(User $user): void
    {
        $this->saved[] = $user;
    }

    public function delete(User $user): void
    {
        $this->saved = array_values(array_filter(
            $this->saved,
            static fn (User $saved): bool => $saved !== $user,
        ));
    }
}
