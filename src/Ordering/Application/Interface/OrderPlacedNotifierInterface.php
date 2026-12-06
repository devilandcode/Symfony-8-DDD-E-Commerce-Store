<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Domain\ValueObject\CustomerContact;

/** Port that informs the customer and the store after an order has been committed. */
interface OrderPlacedNotifierInterface
{
    public function notify(string $orderNumber, CustomerContact $contact, ?string $comment): void;
}
