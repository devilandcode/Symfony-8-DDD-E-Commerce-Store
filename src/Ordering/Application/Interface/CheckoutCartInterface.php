<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Application\Output\CheckoutCartLineDTO;

/** Port to the current visitor's cart (Cart context). */
interface CheckoutCartInterface
{
    /** @return list<CheckoutCartLineDTO> the lines the visitor sees in the cart (available products only) */
    public function currentLines(): array;

    public function clear(): void;
}
