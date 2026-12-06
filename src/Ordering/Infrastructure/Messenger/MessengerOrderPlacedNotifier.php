<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Messenger;

use App\Ordering\Application\Interface\OrderPlacedNotifierInterface;
use App\Ordering\Application\Order\Notification\AdminOrderPlacedNotification;
use App\Ordering\Application\Order\Notification\CustomerOrderPlacedNotification;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Publishes the two order notifications on the application bus. Recipient addresses come from the contact
 * already stored on the order and from the contacts settings section; this adapter does not interpret HTTP input.
 */
final readonly class MessengerOrderPlacedNotifier implements OrderPlacedNotifierInterface
{
    public function __construct(
        private MessageBusInterface $messageBus,
        private ListContactSettingsHandler $listContactSettings,
    ) {
    }

    public function notify(string $orderNumber, CustomerContact $contact, ?string $comment): void
    {
        $adminRecipients = ($this->listContactSettings)()->callbackRecipientEmails();

        $this->messageBus->dispatch(new CustomerOrderPlacedNotification(
            $orderNumber,
            $contact->getEmail(),
            $contact->getFirstName(),
        ));
        $this->messageBus->dispatch(new AdminOrderPlacedNotification(
            $orderNumber,
            $adminRecipients,
            trim($contact->getFirstName().' '.$contact->getLastName()),
            $contact->getEmail(),
            $contact->getPhone(),
            $comment,
        ));
    }
}
