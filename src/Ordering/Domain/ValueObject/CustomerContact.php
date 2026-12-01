<?php

declare(strict_types=1);

namespace App\Ordering\Domain\ValueObject;

use App\Ordering\Domain\Exception\InvalidOrderDataException;
use Doctrine\ORM\Mapping as ORM;

/** Who receives the order. Captured per order, independent of a customer account. */
#[ORM\Embeddable]
final readonly class CustomerContact
{
    private const int MAX_NAME_LENGTH = 100;
    private const string PHONE_PATTERN = '/\A\+?[0-9][0-9 ()\-]{5,23}[0-9]\z/';

    #[ORM\Column(name: 'customer_first_name', type: 'string', length: 100, nullable: false)]
    private string $firstName;

    #[ORM\Column(name: 'customer_last_name', type: 'string', length: 100, nullable: false)]
    private string $lastName;

    #[ORM\Column(name: 'customer_phone', type: 'string', length: 32, nullable: false)]
    private string $phone;

    #[ORM\Column(name: 'customer_email', type: 'string', length: 255, nullable: false)]
    private string $email;

    public function __construct(string $firstName, string $lastName, string $phone, string $email)
    {
        $this->firstName = self::name($firstName, 'First name');
        $this->lastName = self::name($lastName, 'Last name');

        $phone = trim($phone);
        if (1 !== preg_match(self::PHONE_PATTERN, $phone)) {
            throw new InvalidOrderDataException('Phone number must contain 7 to 25 digits, spaces, brackets or dashes, optionally starting with +.');
        }
        $this->phone = $phone;

        $email = mb_strtolower(trim($email));
        if (mb_strlen($email) > 255 || false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidOrderDataException('E-mail address is invalid.');
        }
        $this->email = $email;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    private static function name(string $value, string $label): string
    {
        $value = trim($value);
        if ('' === $value || mb_strlen($value) > self::MAX_NAME_LENGTH) {
            throw new InvalidOrderDataException(sprintf('%s must contain 1 to %d characters.', $label, self::MAX_NAME_LENGTH));
        }

        return $value;
    }
}
