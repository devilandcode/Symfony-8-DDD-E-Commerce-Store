<?php

declare(strict_types=1);

namespace App\Cart\Application\FrontUseCases\AddToCart;

use App\Cart\Application\FrontUseCases\Exception\ProductNotFoundException;
use App\Cart\Application\FrontUseCases\Exception\ProductNotPurchasableException;
use App\Cart\Application\FrontUseCases\Input\AddToCartDTO;
use App\Cart\Application\FrontUseCases\Output\CartSummaryDTO;
use App\Cart\Application\Interface\CartOwnerProviderInterface;
use App\Cart\Application\Interface\PurchasableProductProviderInterface;
use App\Cart\Domain\Entity\Cart;
use App\Cart\Domain\Exception\InvalidCartQuantityException;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Cart\Domain\ValueObject\Quantity;
use App\Cart\Domain\ValueObject\StockLimit;
use App\Shared\Application\TransactionInterface;

final readonly class AddToCartHandler
{
    public function __construct(
        private CartRepositoryInterface $cartRepository,
        private CartOwnerProviderInterface $ownerProvider,
        private PurchasableProductProviderInterface $productProvider,
        private TransactionInterface $transaction,
    ) {
    }

    /**
     * @throws ProductNotFoundException
     * @throws ProductNotPurchasableException
     * @throws InvalidCartQuantityException
     */
    public function __invoke(AddToCartDTO $data): CartSummaryDTO
    {
        $product = $this->productProvider->find($data->productId)
            ?? throw ProductNotFoundException::withId($data->productId);

        if (!$product->canBePurchased()) {
            throw ProductNotPurchasableException::withId($data->productId);
        }

        $owner = $this->ownerProvider->resolveCurrent();

        return $this->transaction->run(function () use ($data, $owner): CartSummaryDTO {
            $now = new \DateTimeImmutable();
            $cart = $this->cartRepository->lockByOwner($owner) ?? Cart::create($owner, $now);

            $product = $this->productProvider->lock($data->productId)
                ?? throw ProductNotFoundException::withId($data->productId);

            if (!$product->canBePurchased()) {
                throw ProductNotPurchasableException::withId($data->productId);
            }

            $cart->addProduct($product->id, Quantity::of($data->quantity), StockLimit::ofUnits($product->availableUnits), $now);

            $this->cartRepository->save($cart);

            return new CartSummaryDTO($cart->getTotalQuantity(), $cart->getProductIds());
        });
    }
}
