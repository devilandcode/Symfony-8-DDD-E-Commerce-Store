<?php

declare(strict_types=1);

namespace App\Customer\Application\FrontUseCases\GetContactDetails;

use App\Customer\Application\FrontUseCases\GetContactDetails\Output\ContactDetailsDTO;
use App\Customer\Domain\Repository\UserRepositoryInterface;

/** Contact details of a customer account, e.g. to prefill the checkout form. */
final readonly class GetContactDetailsHandler
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function __invoke(int $userId): ?ContactDetailsDTO
    {
        $user = $this->users->findById($userId);

        return null === $user ? null : new ContactDetailsDTO(
            $user->getName()->getName(),
            (string) $user->getSurname()->getSurname(),
            $user->getEmail()->getEmail(),
            $user->getPhone(),
        );
    }
}
