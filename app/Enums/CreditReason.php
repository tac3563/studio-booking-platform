<?php

namespace App\Enums;

enum CreditReason: string
{
    case Granted = 'granted';
    case Purchased = 'purchased';
    case Spent = 'spent';
    case Refunded = 'refunded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Granted => __('Given by the studio'),
            self::Purchased => __('Bought'),
            self::Spent => __('Booked a class'),
            self::Refunded => __('Refunded'),
            self::Expired => __('Expired'),
        };
    }
}
