<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\Notification;

final readonly class AdminOrderPlacedNotification
{
    /**
     * @param list<string> $recipientEmails
     */
    public function __construct(
        public string $orderNumber,
        public array $recipientEmails,
        public string $customerName,
        public string $customerEmail,
        public string $customerPhone,
        public ?string $customerComment,
    ) {
    }
}
