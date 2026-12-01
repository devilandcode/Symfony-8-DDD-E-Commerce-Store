<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\AdminUseCases\UpdateOrderDetails;

use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderDetailsDTO;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Shared\Application\TransactionInterface;

/**
 * Edits customer contact details, pickup point and comment. Keeping the same pickup point keeps its original
 * snapshot; switching takes a snapshot of the new, active pickup point.
 */
final readonly class UpdateOrderDetailsHandler
{
    public function __construct(
        private TransactionInterface $transaction,
        private OrderRepositoryInterface $orders,
        private DeliveryRepositoryInterface $deliveries,
    ) {
    }

    public function __invoke(UpdateOrderDetailsDTO $input): void
    {
        $contact = new CustomerContact($input->firstName, $input->lastName, $input->phone, $input->email);

        $this->transaction->run(function () use ($input, $contact): void {
            $now = new \DateTimeImmutable();
            $order = $this->orders->lockById($input->orderId) ?? throw OrderNotFoundException::create();

            $order->updateCustomerContact($contact, $now);
            $order->updateComment($input->comment, $now);

            if ($order->getPickupPoint()->getDeliveryId() !== $input->deliveryId) {
                $delivery = $this->deliveries->findById($input->deliveryId);
                if (null === $delivery || !$delivery->isActive()) {
                    throw PickupPointUnavailableException::create();
                }

                $order->changePickupPoint($delivery->toPickupPoint(), $now);
            }

            $this->orders->save($order);
        });
    }
}
