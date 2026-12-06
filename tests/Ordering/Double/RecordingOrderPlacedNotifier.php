<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Application\Interface\OrderPlacedNotifierInterface;
use App\Ordering\Domain\ValueObject\CustomerContact;

final class RecordingOrderPlacedNotifier implements OrderPlacedNotifierInterface
{
    /** @var list<array{orderNumber: string, contact: CustomerContact, comment: ?string}> */
    public array $notifications = [];

    public function notify(string $orderNumber, CustomerContact $contact, ?string $comment): void
    {
        $this->notifications[] = [
            'orderNumber' => $orderNumber,
            'contact' => $contact,
            'comment' => $comment,
        ];
    }
}
