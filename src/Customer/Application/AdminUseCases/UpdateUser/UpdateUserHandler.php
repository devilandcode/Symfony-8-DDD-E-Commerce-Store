<?php

declare(strict_types=1);

namespace App\Customer\Application\AdminUseCases\UpdateUser;

use App\Customer\Application\AdminUseCases\Exception\UserEmailAlreadyInUseException;
use App\Customer\Application\AdminUseCases\Exception\UserNotFoundException;
use App\Customer\Application\AdminUseCases\UpdateUser\Input\UpdateUserDTO;
use App\Customer\Application\PasswordHasherInterface;
use App\Customer\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\FlusherInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class UpdateUserHandler
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(UpdateUserDTO $userDTO): void
    {
        $user = $this->userRepository->findById($userDTO->id)
            ?? throw UserNotFoundException::withId($userDTO->id);
        $existingUser = $this->userRepository->findByEmail($userDTO->email);

        if (null !== $existingUser && $existingUser->getId() !== $user->getId()) {
            throw new UserEmailAlreadyInUseException(sprintf('A user with email "%s" already exists.', $userDTO->email->getEmail()));
        }

        $now = new \DateTime();
        $user->updateProfile(
            $userDTO->name,
            $userDTO->surname,
            $userDTO->email,
            $userDTO->role,
            $userDTO->status,
            $now,
        );

        if (null !== $userDTO->plainPassword) {
            $passwordHash = $this->passwordHasher->hash($userDTO->plainPassword);
            $user->changePassword($passwordHash, $now);
        }

        $this->userRepository->save($user);

        try {
            $this->flusher->commit();
        } catch (UniqueConstraintViolationException $exception) {
            throw new UserEmailAlreadyInUseException(sprintf('A user with email "%s" already exists.', $userDTO->email->getEmail()), previous: $exception);
        }
    }
}
