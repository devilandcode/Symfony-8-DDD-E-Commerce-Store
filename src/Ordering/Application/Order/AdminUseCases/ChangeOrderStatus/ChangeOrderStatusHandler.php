<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\ChangeOrderStatus;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Order\AdminUseCases\Input\ChangeOrderStatusDTO;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Shared\Application\TransactionInterface;

/** Moves an order along its lifecycle. Cancelling returns the reserved units to stock in the same transaction. */
final readonly class ChangeOrderStatusHandler
{
    public function __construct(
        private TransactionInterface $transaction,
        private OrderRepositoryInterface $orders,
        private CatalogStockInterface $stock,
    ) {
    }

    public function __invoke(ChangeOrderStatusDTO $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $order = $this->orders->lockById($input->orderId) ?? throw OrderNotFoundException::create();

            $reservedBefore = $order->reservedQuantities();
            $order->changeStatus($input->status, new \DateTimeImmutable());
            $released = array_diff_key($reservedBefore, $order->reservedQuantities());

            if ([] !== $released) {
                $this->stock->lockForOrder(array_keys($released));
                foreach ($released as $productId => $units) {
                    $this->stock->restock($productId, $units);
                }
            }

            $this->orders->save($order);
        });
    }
}
