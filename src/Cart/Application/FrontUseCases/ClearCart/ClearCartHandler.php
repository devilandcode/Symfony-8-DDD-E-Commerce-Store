<?php

declare(strict_types=1);

namespace App\Cart\Application\FrontUseCases\ClearCart;

use App\Cart\Application\Interface\CartOwnerProviderInterface;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\FlusherInterface;

/** Empties the current visitor's cart. A visitor without a cart has nothing to clear. */
final readonly class ClearCartHandler
{
    public function __construct(
        private CartRepositoryInterface $cartRepository,
        private CartOwnerProviderInterface $ownerProvider,
        private FlusherInterface $flusher,
    ) {
    }

    public function __invoke(): void
    {
        $owner = $this->ownerProvider->findCurrent();
        $cart = null === $owner ? null : $this->cartRepository->findByOwner($owner);

        if (null === $cart || $cart->isEmpty()) {
            return;
        }

        $cart->clear(new \DateTime());
        $this->cartRepository->save($cart);
        $this->flusher->commit();
    }
}
