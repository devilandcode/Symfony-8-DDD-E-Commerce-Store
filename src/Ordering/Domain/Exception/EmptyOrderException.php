<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

final class EmptyOrderException extends OrderingDomainException
{
    public static function create(): self
    {
        return new self('An order must contain at least one product. Cancel the order instead of removing its last item.');
    }
}
