<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Cart;

use App\Cart\Application\FrontUseCases\ClearCart\ClearCartHandler;
use App\Cart\Application\FrontUseCases\GetCart\GetCartHandler;
use App\Ordering\Application\Interface\CheckoutCartInterface;
use App\Ordering\Application\Output\CheckoutCartLineDTO;

/** Reaches the visitor's cart only through Cart application use cases. */
final readonly class CartCheckoutAdapter implements CheckoutCartInterface
{
    public function __construct(
        private GetCartHandler $getCart,
        private ClearCartHandler $clearCart,
    ) {
    }

    public function currentLines(): array
    {
        $lines = [];
        foreach (($this->getCart)()->items as $item) {
            $lines[] = new CheckoutCartLineDTO($item->productId, $item->quantity);
        }

        return $lines;
    }

    public function clear(): void
    {
        ($this->clearCart)();
    }
}
