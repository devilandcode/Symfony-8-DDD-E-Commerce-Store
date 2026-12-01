<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\UpdateOrderItems;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderItemsDTO;
use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use App\Shared\Application\TransactionInterface;

/**
 * Changes quantities, removes items and adds a product, then moves the difference in stock: more units are withdrawn
 * (rejected when the locked stock is insufficient), fewer units are returned. Totals are recalculated by the Order.
 * The order and all touched product rows are locked for the whole transaction.
 */
final readonly class UpdateOrderItemsHandler
{
    public function __construct(
        private TransactionInterface $transaction,
        private OrderRepositoryInterface $orders,
        private CatalogStockInterface $stock,
    ) {
    }

    public function __invoke(UpdateOrderItemsDTO $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $now = new \DateTimeImmutable();
            $order = $this->orders->lockById($input->orderId) ?? throw OrderNotFoundException::create();

            $before = $order->reservedQuantities();
            $productIds = array_keys($before + $input->quantities);
            if (null !== $input->addProductId) {
                $productIds[] = $input->addProductId;
            }
            $products = $this->stock->lockForOrder($productIds);

            foreach ($input->quantities as $productId => $quantity) {
                if ($quantity === $order->quantityOf($productId)) {
                    continue;
                }

                0 === $quantity
                    ? $order->removeItem($productId, $now)
                    : $order->changeItemQuantity($productId, $quantity, $now);
            }

            if (null !== $input->addProductId) {
                $product = $products[$input->addProductId] ?? null;
                if (null === $product || !$product->isActive) {
                    throw ProductUnavailableException::withId($input->addProductId);
                }

                $order->addItem(new OrderLine(
                    $product->id,
                    $product->title,
                    $product->slug,
                    Money::of($product->priceMinorUnits, $product->currencyCode),
                    $product->oldPriceMinorUnits,
                    $input->addQuantity,
                ), $now);
            }

            $this->moveStock($before, $order);
            $this->orders->save($order);
        });
    }

    /** @param array<int, int> $before */
    private function moveStock(array $before, Order $order): void
    {
        $after = $order->reservedQuantities();

        foreach (array_keys($before + $after) as $productId) {
            $delta = ($after[$productId] ?? 0) - ($before[$productId] ?? 0);

            if ($delta > 0) {
                $this->stock->withdraw($productId, $delta);
            } elseif ($delta < 0) {
                $this->stock->restock($productId, -$delta);
            }
        }
    }
}
