<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Delivery;

use App\Ordering\Application\Delivery\AdminUseCases\Input\DeliveryDataDTO;
use App\Ordering\Application\Delivery\AdminUseCases\Output\DeliveryViewDTO;
use Symfony\Component\Validator\Constraints as Assert;

final class DeliveryFormData
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public ?string $address = null;

    #[Assert\NotNull]
    public ?int $position = 0;

    public bool $isActive = true;

    public static function fromView(DeliveryViewDTO $delivery): self
    {
        $data = new self();
        $data->name = $delivery->name;
        $data->address = $delivery->address;
        $data->position = $delivery->position;
        $data->isActive = $delivery->isActive;

        return $data;
    }

    public function toDto(): DeliveryDataDTO
    {
        return new DeliveryDataDTO(
            trim((string) $this->name),
            trim((string) $this->address),
            (int) $this->position,
            $this->isActive,
        );
    }
}
