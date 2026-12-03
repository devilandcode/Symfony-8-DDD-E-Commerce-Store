<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Content\Application\Page\FrontUseCases\FindBySlug\FindPageBySlugHandler;
use App\Content\Domain\Repository\PageContentRepositoryInterface;
use App\Content\Domain\Repository\PageRepositoryInterface;
use App\Customer\Application\FrontUseCases\Exception\UserEmailAlreadyInUseException;
use App\Customer\Application\FrontUseCases\RegisterUser\RegisterUserHandler;
use App\Customer\Application\PasswordHasherInterface;
use App\Customer\Application\ValueObject\PlainPassword;
use App\Customer\Domain\Entity\User;
use App\Customer\Domain\Enum\UserRoleEnum;
use App\Customer\Domain\Enum\UserStatusEnum;
use App\Customer\Domain\Repository\UserRepositoryInterface;
use App\Customer\Domain\ValueObject\Email;
use App\Customer\Domain\ValueObject\HashedPassword;
use App\Customer\Domain\ValueObject\Name;
use App\Customer\Domain\ValueObject\Surname;
use App\Shared\Application\FlusherInterface;
use App\Web\Infrastructure\Http\Controller\Account\RegisterController;
use App\Web\Infrastructure\Http\Request\RegisterUserParameters;
use PHPUnit\Framework\TestCase;

final class RegisterControllerTest extends TestCase
{
    public function testRegisterActionLetsTheDuplicateEmailExceptionPropagate(): void
    {
        $users = new class implements UserRepositoryInterface {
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
            }
        };
        $users->save(User::register(
            new Name('Existing'),
            new Surname(),
            new Email('taken@example.com'),
            new HashedPassword('hashed:existing-password'),
            UserRoleEnum::USER,
            UserStatusEnum::ACTIVE,
            new \DateTime(),
        ));
        $hasher = new class implements PasswordHasherInterface {
            public function hash(PlainPassword $plainPassword): HashedPassword
            {
                return new HashedPassword('hashed:'.$plainPassword->getPlainPassword());
            }
        };
        $flusher = new class implements FlusherInterface {
            public function commit(): void
            {
            }
        };
        $controller = new RegisterController(
            new FindPageBySlugHandler(
                $this->createStub(PageRepositoryInterface::class),
                $this->createStub(PageContentRepositoryInterface::class),
            ),
            new RegisterUserHandler($users, $hasher, $flusher),
        );

        $this->expectException(UserEmailAlreadyInUseException::class);

        $controller->registerUser(new RegisterUserParameters(
            name: 'Alice',
            surname: 'Smith',
            email: 'taken@example.com',
            phone: null,
            password: 'password123',
            passwordRepeat: 'password123',
            agree: true,
        ));
    }
}
