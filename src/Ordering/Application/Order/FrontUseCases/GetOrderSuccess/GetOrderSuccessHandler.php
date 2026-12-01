<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\GetOrderSuccess;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Order\FrontUseCases\Input\GetOrderSuccessDTO;
use App\Ordering\Application\Output\OrderDetailsDTO;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;

/**
 * Order confirmation for the visitor who placed it. The URL token alone is not enough: the order must also have been
 * placed in the current session, or belong to the logged-in customer. Every failure looks like "not found".
 */
final readonly class GetOrderSuccessHandler
{
    private const string TOKEN_PATTERN = '/\A[0-9a-f]{64}\z/';

    public function __construct(private OrderRepositoryInterface $orders)
    {
    }

    public function __invoke(GetOrderSuccessDTO $input): OrderDetailsDTO
    {
        if (1 !== preg_match(self::TOKEN_PATTERN, $input->accessToken)) {
            throw OrderNotFoundException::create();
        }

        $placedInSession = \in_array($input->accessToken, $input->placedInSessionTokens, true);
        $order = $this->orders->findByAccessTokenHash(hash('sha256', $input->accessToken));

        if (null === $order) {
            throw OrderNotFoundException::create();
        }

        $placedByCustomer = null !== $input->customerId && $order->isPlacedBy($input->customerId);
        if (!$placedInSession && !$placedByCustomer) {
            throw OrderNotFoundException::create();
        }

        return OrderDetailsDTO::fromOrder($order);
    }
}
