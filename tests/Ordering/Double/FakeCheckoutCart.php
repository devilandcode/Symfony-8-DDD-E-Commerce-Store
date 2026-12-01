<?php

declare(strict_types=1);

namespace App\Tests\Ordering\Double;

use App\Ordering\Application\Interface\CheckoutCartInterface;
use App\Ordering\Application\Output\CheckoutCartLineDTO;

final class FakeCheckoutCart implements CheckoutCartInterface
{
    public bool $cleared = false;

    /** @param array<int, int> $quantities quantity per product id */
    public function __construct(public array $quantities = [])
    {
    }

    public function currentLines(): array
    {
        $lines = [];
        foreach ($this->quantities as $productId => $quantity) {
            $lines[] = new CheckoutCartLineDTO($productId, $quantity);
        }

        return $lines;
    }

    public function clear(): void
    {
        $this->quantities = [];
        $this->cleared = true;
    }
}
