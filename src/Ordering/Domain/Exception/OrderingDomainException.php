<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Exception;

/** A business rule of the Ordering context rejected the operation. The message is safe to show to the user. */
abstract class OrderingDomainException extends \DomainException
{
}
