<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Input;

final readonly class GetOrderSuccessDTO
{
    /**
     * @param string       $accessToken           token from the confirmation URL
     * @param list<string> $placedInSessionTokens tokens of the orders placed in the visitor's session
     * @param int|null     $customerId            the logged-in customer, if any
     */
    public function __construct(
        public string $accessToken,
        public array $placedInSessionTokens,
        public ?int $customerId,
    ) {
    }
}
