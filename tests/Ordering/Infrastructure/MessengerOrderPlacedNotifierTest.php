<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Infrastructure;

use App\Ordering\Application\Order\Notification\AdminOrderPlacedNotification;
use App\Ordering\Application\Order\Notification\CustomerOrderPlacedNotification;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Ordering\Infrastructure\Messenger\MessengerOrderPlacedNotifier;
use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use App\Setting\Domain\Entity\SettingSection;
use App\Setting\Domain\Enum\SettingSectionKey;
use App\Setting\Domain\ValueObject\ContactsSettings;
use App\Tests\Setting\Double\InMemorySettingSectionRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessengerOrderPlacedNotifierTest extends TestCase
{
    public function testItPublishesCustomerAndAdminNotificationsFromTheStoredContactAndCallbackAddresses(): void
    {
        $repository = new InMemorySettingSectionRepository();
        $repository->sections[SettingSectionKey::CONTACTS->value] = new SettingSection(
            new ContactsSettings(email_callback: ' admin-one@example.test, ,admin-two@example.test '),
        );
        $bus = new RecordingMessageBus();
        $notifier = new MessengerOrderPlacedNotifier($bus, new ListContactSettingsHandler($repository));

        $notifier->notify(
            'HV-123',
            new CustomerContact('Jane', 'Doe', '+375 29 123-45-67', 'jane@example.com'),
            'Call me',
        );

        self::assertEquals([
            new CustomerOrderPlacedNotification('HV-123', 'jane@example.com', 'Jane'),
            new AdminOrderPlacedNotification(
                'HV-123',
                ['admin-one@example.test', 'admin-two@example.test'],
                'Jane Doe',
                'jane@example.com',
                '+375 29 123-45-67',
                'Call me',
            ),
        ], $bus->messages);
    }

    public function testMissingContactSettingsStillPublishAnAdminNotificationWithNoRecipients(): void
    {
        $bus = new RecordingMessageBus();
        $notifier = new MessengerOrderPlacedNotifier($bus, new ListContactSettingsHandler(new InMemorySettingSectionRepository()));

        $notifier->notify(
            'HV-123',
            new CustomerContact('Jane', 'Doe', '+375 29 123-45-67', 'jane@example.com'),
            null,
        );

        self::assertEquals([
            new CustomerOrderPlacedNotification('HV-123', 'jane@example.com', 'Jane'),
            new AdminOrderPlacedNotification('HV-123', [], 'Jane Doe', 'jane@example.com', '+375 29 123-45-67', null),
        ], $bus->messages);
    }
}

final class RecordingMessageBus implements MessageBusInterface
{
    /** @var list<object> */
    public array $messages = [];

    public function dispatch(object $message, array $stamps = []): Envelope
    {
        $this->messages[] = $message;

        return new Envelope($message, $stamps);
    }
}
