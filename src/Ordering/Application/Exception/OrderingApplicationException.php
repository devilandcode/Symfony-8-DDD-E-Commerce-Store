<?php

declare(strict_types=1);

namespace App\Ordering\Application\Exception;

/** A use case of the Ordering context was rejected. The message is safe to show to the user. */
abstract class OrderingApplicationException extends \RuntimeException
{
}
