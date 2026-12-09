<?php

declare(strict_types=1);

namespace App\Ordering\Application\Interface;

use App\Ordering\Application\Output\CheckoutCartLineDTO;

/** Port to the current visitor's cart (Cart context). */
interface CheckoutCartInterface
{
    /**
     * Every line stored in the current cart, including products that can no longer be bought.
     * Must run inside the place-order transaction: the cart row stays locked until that transaction ends.
     *
     * @return list<CheckoutCartLineDTO>
     */
    public function currentLines(): array;

    /** Empties the cart locked by currentLines(). The caller commits. */
    public function clear(): void;
}
