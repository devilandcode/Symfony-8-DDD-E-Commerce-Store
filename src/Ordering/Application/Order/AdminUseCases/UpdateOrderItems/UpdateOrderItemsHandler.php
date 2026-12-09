<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\UpdateOrderItems;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderItemsDTO;
use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Exception\EmptyOrderException;
use App\Ordering\Domain\Exception\OrderItemNotFoundException;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use App\Shared\Application\TransactionInterface;

/**
 * Replaces quantities, removes lines and adds a product, then moves the difference in stock.
 * The finished order is checked for emptiness before any line changes, so the last line can be
 * swapped for another product. A product that remains keeps its price snapshot.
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
            $final = $this->finalQuantities($before, $input);
            if ([] === $final) {
                throw EmptyOrderException::create();
            }

            $products = $this->stock->lockForOrder(array_keys($before + $final));

            foreach ($final as $productId => $quantity) {
                if (isset($before[$productId])) {
                    continue;
                }

                $product = $products[$productId] ?? null;
                if (null === $product || !$product->isActive) {
                    throw ProductUnavailableException::withId($productId);
                }

                $order->addItem(new OrderLine(
                    $product->id,
                    $product->title,
                    $product->slug,
                    Money::of($product->priceMinorUnits, $product->currencyCode),
                    $product->oldPriceMinorUnits,
                    $quantity,
                ), $now);
            }

            foreach ($final as $productId => $quantity) {
                if (!isset($before[$productId]) || $quantity === $before[$productId]) {
                    continue;
                }

                $order->changeItemQuantity($productId, $quantity, $now);
            }

            foreach (array_keys($before) as $productId) {
                if (!isset($final[$productId])) {
                    $order->removeItem($productId, $now);
                }
            }

            $this->moveStock($before, $order);
            $this->orders->save($order);
        });
    }

    /**
     * @param array<int, int> $before
     *
     * @return array<int, int>
     */
    private function finalQuantities(array $before, UpdateOrderItemsDTO $input): array
    {
        $final = $before;

        foreach ($input->quantities as $productId => $quantity) {
            if (!array_key_exists($productId, $before)) {
                throw OrderItemNotFoundException::withProductId($productId);
            }

            if (0 === $quantity) {
                unset($final[$productId]);
                continue;
            }

            $final[$productId] = $quantity;
        }

        if (null !== $input->addProductId) {
            $final[$input->addProductId] = ($final[$input->addProductId] ?? 0) + $input->addQuantity;
        }

        return $final;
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
