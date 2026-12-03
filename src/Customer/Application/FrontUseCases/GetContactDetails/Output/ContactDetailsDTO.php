<?php

declare(strict_types=1);

namespace App\Customer\Application\FrontUseCases\GetContactDetails\Output;

final readonly class ContactDetailsDTO
{
    public function __construct(
        public string $name,
        public string $surname,
        public string $email,
        public ?string $phone,
    ) {
    }
}
