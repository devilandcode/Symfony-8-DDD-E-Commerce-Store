<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\Notification;

final readonly class CustomerOrderPlacedNotification
{
    public function __construct(
        public string $orderNumber,
        public string $recipientEmail,
        public string $customerFirstName,
    ) {
    }
}
