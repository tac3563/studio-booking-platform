<?php

namespace App\Enums;

enum StudioRole: string
{
    case Owner = 'owner';
    case Instructor = 'instructor';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => __('Owner'),
            self::Instructor => __('Instructor'),
            self::Member => __('Member'),
        };
    }
}
