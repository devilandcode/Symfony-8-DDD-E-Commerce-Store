<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Request;

use App\Customer\Application\FrontUseCases\RegisterUser\Input\RegisterUserDTO;
use App\Customer\Application\ValueObject\PlainPassword;
use App\Customer\Domain\ValueObject\Email;
use App\Customer\Domain\ValueObject\Name;
use App\Customer\Domain\ValueObject\Surname;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final readonly class RegisterUserParameters
{
    public function __construct(
        #[Assert\NotBlank(message: 'Please enter your name.')]
        #[Assert\Length(max: 255)]
        public string $name,
        #[Assert\Length(max: 255)]
        public ?string $surname = null,
        #[Assert\NotBlank(message: 'Please enter your e-mail.')]
        #[Assert\Email(message: 'Please enter a valid e-mail address.')]
        public string $email = '',
        #[Assert\Length(max: 255)]
        public ?string $phone = null,
        #[Assert\NotBlank(message: 'Please enter a password.')]
        #[Assert\Length(min: 8, minMessage: 'A password must contain at least 8 characters.')]
        public string $password = '',
        #[Assert\NotBlank(message: 'Please repeat your password.')]
        public string $passwordRepeat = '',
        #[Assert\IsTrue(message: 'Please agree to the processing of personal data.')]
        public bool $agree = false,
    ) {
    }

    #[Assert\Callback]
    public function validatePasswords(ExecutionContextInterface $context): void
    {
        if ('' !== $this->password && '' !== $this->passwordRepeat && $this->password !== $this->passwordRepeat) {
            $context->buildViolation('Please repeat the same password.')
                ->atPath('passwordRepeat')
                ->addViolation();
        }
    }

    public function toDto(): RegisterUserDTO
    {
        return new RegisterUserDTO(
            new Name($this->name),
            new Surname($this->surname),
            new Email($this->email),
            new PlainPassword($this->password),
            $this->phone,
        );
    }
}
