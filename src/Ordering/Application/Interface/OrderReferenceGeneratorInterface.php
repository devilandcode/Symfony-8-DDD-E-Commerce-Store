<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Domain\ValueObject\OrderNumber;

interface OrderReferenceGeneratorInterface
{
    public function nextNumber(\DateTimeImmutable $placedAt): OrderNumber;

    public function nextAccessToken(): string;
}
