<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Input;

final readonly class PlaceOrderDTO
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $phone,
        public string $email,
        public int $deliveryId,
        public ?string $comment,
        public ?string $promoCode,
        public bool $personalDataConsent,
        public ?int $customerId,
    ) {
    }
}
