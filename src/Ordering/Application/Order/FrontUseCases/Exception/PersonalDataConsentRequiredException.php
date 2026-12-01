<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\Exception;

use App\Ordering\Application\Exception\OrderingApplicationException;

final class PersonalDataConsentRequiredException extends OrderingApplicationException
{
    public static function create(): self
    {
        return new self('Consent to the processing of personal data is required to place an order.');
    }
}
