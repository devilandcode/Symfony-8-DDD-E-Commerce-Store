<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Infrastructure;

use App\Ordering\Application\Order\Notification\AdminOrderPlacedNotification;
use App\Ordering\Application\Order\Notification\CustomerOrderPlacedNotification;
use App\Ordering\Infrastructure\Messenger\Handler\SendAdminOrderNotificationHandler;
use App\Ordering\Infrastructure\Messenger\Handler\SendCustomerOrderNotificationHandler;
use App\Ordering\Infrastructure\Messenger\OrderNotificationMailer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class OrderNotificationHandlersTest extends TestCase
{
    public function testCustomerNotificationSendsOrderConfirmationToTheCustomer(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('orders@example.test', $email->getFrom()[0]->getAddress());
                self::assertSame('customer@example.test', $email->getTo()[0]->getAddress());
                self::assertSame('We received your order HV-123', $email->getSubject());
                self::assertStringContainsString('Thank you for your order HV-123', (string) $email->getTextBody());

                return true;
            }));

        $handler = new SendCustomerOrderNotificationHandler(new OrderNotificationMailer($mailer, 'orders@example.test'));
        $handler(new CustomerOrderPlacedNotification('HV-123', 'customer@example.test', 'Jane'));
    }

    public function testAdminNotificationSendsCustomerDetailsAndReplyAddressToConfiguredRecipients(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('admin-one@example.test', $email->getTo()[0]->getAddress());
                self::assertSame('admin-two@example.test', $email->getTo()[1]->getAddress());
                self::assertSame('customer@example.test', $email->getReplyTo()[0]->getAddress());
                self::assertStringContainsString('Customer: Jane Doe', (string) $email->getTextBody());
                self::assertStringContainsString('Phone: +375 29 123-45-67', (string) $email->getTextBody());

                return true;
            }));

        $handler = new SendAdminOrderNotificationHandler(new OrderNotificationMailer($mailer, 'orders@example.test'));
        $handler(new AdminOrderPlacedNotification(
            'HV-123',
            ['admin-one@example.test', 'admin-two@example.test'],
            'Jane Doe',
            'customer@example.test',
            '+375 29 123-45-67',
            'Please call before delivery.',
        ));
    }
}
