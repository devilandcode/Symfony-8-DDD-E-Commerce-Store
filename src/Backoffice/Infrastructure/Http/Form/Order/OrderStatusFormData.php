<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use App\Ordering\Domain\Enum\OrderStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class OrderStatusFormData
{
    #[Assert\NotNull(message: 'Please choose the new status.')]
    public ?OrderStatus $status = null;
}
