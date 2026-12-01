<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use App\Ordering\Application\Order\AdminUseCases\Input\UpdateOrderDetailsDTO;
use App\Ordering\Application\Output\OrderDetailsDTO;
use Symfony\Component\Validator\Constraints as Assert;

final class OrderDetailsFormData
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 100)]
    public ?string $lastName = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 32)]
    public ?string $phone = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    public ?string $email = null;

    #[Assert\NotNull]
    public ?int $deliveryId = null;

    #[Assert\Length(max: 2000)]
    public ?string $comment = null;

    public static function fromOrder(OrderDetailsDTO $order): self
    {
        $data = new self();
        $data->firstName = $order->firstName;
        $data->lastName = $order->lastName;
        $data->phone = $order->phone;
        $data->email = $order->email;
        $data->deliveryId = $order->deliveryId;
        $data->comment = $order->comment;

        return $data;
    }

    public function toDto(int $orderId): UpdateOrderDetailsDTO
    {
        return new UpdateOrderDetailsDTO(
            $orderId,
            (string) $this->firstName,
            (string) $this->lastName,
            (string) $this->phone,
            (string) $this->email,
            (int) $this->deliveryId,
            $this->comment,
        );
    }
}
