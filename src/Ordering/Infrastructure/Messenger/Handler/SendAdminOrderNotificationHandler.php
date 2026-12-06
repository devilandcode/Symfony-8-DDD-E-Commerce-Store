<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Messenger\Handler;

use App\Ordering\Application\Order\Notification\AdminOrderPlacedNotification;
use App\Ordering\Infrastructure\Messenger\OrderNotificationMailer;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendAdminOrderNotificationHandler
{
    public function __construct(private OrderNotificationMailer $mailer)
    {
    }

    public function __invoke(AdminOrderPlacedNotification $notification): void
    {
        $comment = null === $notification->customerComment ? '' : "\nCustomer comment: ".$notification->customerComment;
        $body = sprintf(
            "A new order %s was placed.\n\nCustomer: %s\nE-mail: %s\nPhone: %s%s\n",
            $notification->orderNumber,
            $notification->customerName,
            $notification->customerEmail,
            $notification->customerPhone,
            $comment,
        );

        $this->mailer->send(
            $notification->recipientEmails,
            sprintf('New order %s', $notification->orderNumber),
            $body,
            $notification->customerEmail,
        );
    }
}
