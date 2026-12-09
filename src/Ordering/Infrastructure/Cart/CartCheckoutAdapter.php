<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Cart;

use App\Cart\Application\Interface\CartOwnerProviderInterface;
use App\Cart\Domain\Entity\Cart;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Ordering\Application\Interface\CheckoutCartInterface;
use App\Ordering\Application\Output\CheckoutCartLineDTO;

final readonly class CartCheckoutAdapter implements CheckoutCartInterface
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private CartOwnerProviderInterface $owners,
    ) {
    }

    public function currentLines(): array
    {
        $cart = $this->lockCurrent();
        if (null === $cart) {
            return [];
        }

        $lines = [];
        foreach ($cart->getItems() as $item) {
            $lines[] = new CheckoutCartLineDTO($item->getProductId(), $item->getQuantity()->getValue());
        }

        return $lines;
    }

    public function clear(): void
    {
        $cart = $this->lockCurrent();
        if (null === $cart || $cart->isEmpty()) {
            return;
        }

        $cart->clear(new \DateTimeImmutable());
        $this->carts->save($cart);
    }

    private function lockCurrent(): ?Cart
    {
        $owner = $this->owners->findCurrent();
        if (null === $owner) {
            return null;
        }

        return $this->carts->lockByOwner($owner);
    }
}
