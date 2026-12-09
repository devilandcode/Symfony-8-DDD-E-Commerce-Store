<?php

declare(strict_types=1);

namespace App\Cart\Application\FrontUseCases\RemoveFromCart;

use App\Cart\Application\FrontUseCases\Input\RemoveFromCartDTO;
use App\Cart\Application\FrontUseCases\Output\CartSummaryDTO;
use App\Cart\Application\Interface\CartOwnerProviderInterface;
use App\Cart\Domain\Exception\ProductNotInCartException;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\TransactionInterface;

final readonly class RemoveFromCartHandler
{
    public function __construct(
        private CartRepositoryInterface $cartRepository,
        private CartOwnerProviderInterface $ownerProvider,
        private TransactionInterface $transaction,
    ) {
    }

    /** @throws ProductNotInCartException */
    public function __invoke(RemoveFromCartDTO $data): CartSummaryDTO
    {
        $owner = $this->ownerProvider->findCurrent();
        if (null === $owner) {
            throw ProductNotInCartException::withProductId($data->productId);
        }

        return $this->transaction->run(function () use ($data, $owner): CartSummaryDTO {
            $cart = $this->cartRepository->lockByOwner($owner);
            if (null === $cart) {
                throw ProductNotInCartException::withProductId($data->productId);
            }

            $cart->removeProduct($data->productId, new \DateTimeImmutable());
            $this->cartRepository->save($cart);

            return new CartSummaryDTO($cart->getTotalQuantity(), $cart->getProductIds());
        });
    }
}
