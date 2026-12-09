<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Request;

use App\Ordering\Application\Order\FrontUseCases\Input\PlaceOrderDTO;
use Symfony\Component\Validator\Constraints as Assert;

/** HTTP shape of the checkout form. Domain rules are enforced again when the order is placed. */
final readonly class PlaceOrderParameters
{
    public function __construct(
        #[Assert\NotBlank(message: 'Please enter your first name.', normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public string $firstName = '',
        #[Assert\NotBlank(message: 'Please enter your last name.', normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public string $lastName = '',
        #[Assert\NotBlank(message: 'Please enter your phone number.', normalizer: 'trim')]
        #[Assert\Regex(
            pattern: '/\A\s*\+?[0-9][0-9 ()\-]{5,23}[0-9]\s*\z/',
            message: 'Please enter a valid phone number, e.g. +375 29 123-45-67.',
        )]
        public string $phone = '',
        #[Assert\NotBlank(message: 'Please enter your e-mail.', normalizer: 'trim')]
        #[Assert\Email(message: 'Please enter a valid e-mail address.')]
        #[Assert\Length(max: 255)]
        public string $email = '',
        #[Assert\NotNull(message: 'Please choose a pickup point.')]
        public ?int $pickupPoint = null,
        #[Assert\Length(max: 2000)]
        public ?string $comment = null,
        #[Assert\Length(max: 64)]
        public ?string $promoCode = null,
        #[Assert\IsTrue(message: 'Please agree to the processing of personal data.')]
        public bool $personalDataConsent = false,
    ) {
    }

    public function toPlaceOrderDto(?int $customerId): PlaceOrderDTO
    {
        return new PlaceOrderDTO(
            $this->firstName,
            $this->lastName,
            $this->phone,
            $this->email,
            (int) $this->pickupPoint,
            $this->comment,
            $this->promoCode,
            $this->personalDataConsent,
            $customerId,
        );
    }
}
