<?php

namespace App\Enums;

/**
 * Status of a tree order, computed from its dates. An unpaid order stays
 * pending after the deadline: it can still be paid.
 */
enum TreeOrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('trees.status.'.$this->value);
    }

    /**
     * Flux badge color.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Paid => 'green',
            self::PickedUp => 'sky',
            self::Cancelled => 'zinc',
        };
    }
}
