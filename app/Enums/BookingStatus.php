<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Booked = 'booked';
    case Cancelled = 'cancelled';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Booked => __('Booked'),
            self::Cancelled => __('Cancelled'),
            self::Attended => __('Attended'),
            self::NoShow => __('No-show'),
        };
    }

    /**
     * @return list<self>
     */
    public static function holdingAPlace(): array
    {
        return [self::Booked, self::Attended, self::NoShow];
    }
}
