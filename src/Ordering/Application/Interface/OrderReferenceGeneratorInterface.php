<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Domain\ValueObject\OrderNumber;

interface OrderReferenceGeneratorInterface
{
    public function nextNumber(\DateTimeImmutable $placedAt): OrderNumber;

    /** A new unguessable secret (64 lowercase hex characters) granting access to the order confirmation page. */
    public function nextAccessToken(): string;
}
