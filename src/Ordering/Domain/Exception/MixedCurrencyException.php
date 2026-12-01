<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

final class MixedCurrencyException extends OrderingDomainException
{
    public static function create(): self
    {
        return new self('An order can only contain products priced in one currency. Please place a separate order for each currency.');
    }
}
