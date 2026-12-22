<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Placed = 'placed';
    case Locked = 'locked';
    case Packed = 'packed';
    case Dropped = 'dropped';
    case InTransit = 'in-transit';
    case AtHub = 'at-hub';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Placed => 'Placed',
            self::Locked => 'Paid, waiting for harvest',
            self::Packed => 'Packed at farm',
            self::Dropped => 'Checked at Brinchang',
            self::InTransit => 'On chilled truck',
            self::AtHub => 'At Shah Alam hub',
            self::Delivered => 'Delivered',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** 1 to 8 on the tracking bar; 0 when cancelled. */
    public function step(): int
    {
        return $this === self::Cancelled ? 0 : array_search($this, self::cases(), true) + 1;
    }

    public function isDelivered(): bool
    {
        return $this === self::Delivered || $this === self::Completed;
    }
}
