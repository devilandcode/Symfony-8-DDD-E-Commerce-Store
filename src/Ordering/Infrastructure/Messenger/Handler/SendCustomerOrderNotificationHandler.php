<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Messenger\Handler;

use App\Ordering\Application\Order\Notification\CustomerOrderPlacedNotification;
use App\Ordering\Infrastructure\Messenger\OrderNotificationMailer;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendCustomerOrderNotificationHandler
{
    public function __construct(private OrderNotificationMailer $mailer)
    {
    }

    public function __invoke(CustomerOrderPlacedNotification $notification): void
    {
        $this->mailer->send(
            [$notification->recipientEmail],
            sprintf('We received your order %s', $notification->orderNumber),
            sprintf(
                "Hello %s,\n\nThank you for your order %s. We have received it and will contact you if we need any additional information.\n",
                $notification->customerFirstName,
                $notification->orderNumber,
            ),
        );
    }
}
