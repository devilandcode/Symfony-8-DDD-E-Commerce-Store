<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderItemsDTO;
use App\Ordering\Application\Output\OrderDetailsDTO;
use Symfony\Component\Validator\Constraints as Assert;

final class OrderItemsFormData
{
    /** @var array<int, int|null> quantity per product id; 0 removes the item */
    #[Assert\All([new Assert\NotNull(), new Assert\Range(min: 0, max: 100000)])]
    public array $quantities = [];

    public ?int $addProductId = null;

    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 100000)]
    public ?int $addQuantity = 1;

    public static function fromOrder(OrderDetailsDTO $order): self
    {
        $data = new self();
        foreach ($order->items as $item) {
            $data->quantities[$item->productId] = $item->quantity;
        }

        return $data;
    }

    public function toDto(int $orderId): UpdateOrderItemsDTO
    {
        return new UpdateOrderItemsDTO(
            $orderId,
            array_map(static fn (?int $quantity): int => (int) $quantity, $this->quantities),
            $this->addProductId,
            (int) $this->addQuantity,
        );
    }
}
