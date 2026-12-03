<?php

declare(strict_types=1);

namespace App\Customer\Application\FrontUseCases\RegisterUser;

use App\Customer\Application\FrontUseCases\Exception\UserEmailAlreadyInUseException;
use App\Customer\Application\FrontUseCases\RegisterUser\Input\RegisterUserDTO;
use App\Customer\Application\PasswordHasherInterface;
use App\Customer\Domain\Entity\User;
use App\Customer\Domain\Enum\UserRoleEnum;
use App\Customer\Domain\Enum\UserStatusEnum;
use App\Customer\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\FlusherInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class RegisterUserHandler
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(RegisterUserDTO $userDTO): void
    {
        if (null !== $this->userRepository->findByEmail($userDTO->email)) {
            throw new UserEmailAlreadyInUseException(sprintf('A user with email "%s" already exists.', $userDTO->email->getEmail()));
        }

        $now = new \DateTime();
        $user = User::register(
            $userDTO->name,
            $userDTO->surname,
            $userDTO->email,
            $this->passwordHasher->hash($userDTO->plainPassword),
            UserRoleEnum::USER,
            UserStatusEnum::ACTIVE,
            $now,
            $userDTO->phone,
        );

        $this->userRepository->save($user);

        try {
            $this->flusher->commit();
        } catch (UniqueConstraintViolationException $exception) {
            throw new UserEmailAlreadyInUseException(
                sprintf('A user with email "%s" already exists.', $userDTO->email->getEmail()),
                previous: $exception,
            );
        }
    }
}
