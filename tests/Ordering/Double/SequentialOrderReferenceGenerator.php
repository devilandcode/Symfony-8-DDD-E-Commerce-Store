<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Application\Interface\OrderReferenceGeneratorInterface;
use App\Ordering\Domain\ValueObject\OrderNumber;

final class SequentialOrderReferenceGenerator implements OrderReferenceGeneratorInterface
{
    private int $number = 0;
    private int $token = 0;

    public function nextNumber(\DateTimeImmutable $placedAt): OrderNumber
    {
        return OrderNumber::fromString(sprintf('HV-%s-%06d', $placedAt->format('ymd'), ++$this->number));
    }

    public function nextAccessToken(): string
    {
        return str_pad(dechex(++$this->token), 64, 'a', \STR_PAD_LEFT);
    }
}
