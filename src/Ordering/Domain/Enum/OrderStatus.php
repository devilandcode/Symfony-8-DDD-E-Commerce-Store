<?php

declare(strict_types=1);

namespace App\Ordering\Domain\Enum;

/**
 * Order lifecycle: NEW -> CONFIRMED -> READY_FOR_PICKUP -> COMPLETED.
 * Any not yet completed order (NEW, CONFIRMED, READY_FOR_PICKUP) may be CANCELLED. COMPLETED and CANCELLED are final.
 */
enum OrderStatus: string
{
    case NEW = 'new';
    case CONFIRMED = 'confirmed';
    case READY_FOR_PICKUP = 'ready_for_pickup';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NEW => [self::CONFIRMED, self::CANCELLED],
            self::CONFIRMED => [self::READY_FOR_PICKUP, self::CANCELLED],
            self::READY_FOR_PICKUP => [self::COMPLETED, self::CANCELLED],
            self::COMPLETED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return \in_array($target, $this->allowedTransitions(), true);
    }

    /** Items (and therefore reserved stock) may only change before the order is being prepared for pickup. */
    public function allowsItemChanges(): bool
    {
        return self::NEW === $this || self::CONFIRMED === $this;
    }

    public function isFinal(): bool
    {
        return [] === $this->allowedTransitions();
    }

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::CONFIRMED => 'Confirmed',
            self::READY_FOR_PICKUP => 'Ready for pickup',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }
}
