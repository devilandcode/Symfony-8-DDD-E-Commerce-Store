<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

/** Order input (contact details, quantity, pickup point, comment) breaks a domain rule. */
final class InvalidOrderDataException extends OrderingDomainException
{
}
