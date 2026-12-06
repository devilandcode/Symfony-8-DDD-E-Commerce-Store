<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Messenger;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final readonly class OrderNotificationMailer
{
    public function __construct(
        private MailerInterface $mailer,
        #[Autowire('%env(MAILER_FROM)%')]
        private string $senderAddress,
    ) {
    }

    /**
     * @param list<string> $recipientEmails
     */
    public function send(array $recipientEmails, string $subject, string $body, ?string $replyTo = null): void
    {
        if ([] === $recipientEmails) {
            throw new \LogicException('Order notification recipients are not configured.');
        }

        $email = (new Email())
            ->from($this->senderAddress)
            ->to(...$recipientEmails)
            ->subject($subject)
            ->text($body);

        if (null !== $replyTo) {
            $email->replyTo($replyTo);
        }

        $this->mailer->send($email);
    }
}
