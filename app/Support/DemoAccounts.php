<?php

namespace App\Support;

use App\Enums\StudioRole;

/**
 * The seeded accounts behind the demo's one-click logins. They exist only where the
 * demo seeder has run.
 */
class DemoAccounts
{
    public const STUDIO_SLUG = 'harbour-yoga';

    /**
     * @var array<value-of<StudioRole>, string>
     */
    public const EMAILS = [
        'owner' => 'hannah@harbour-yoga.example',
        'instructor' => 'leo@harbour-yoga.example',
        'member' => 'priya@harbour-yoga.example',
    ];

    public static function email(StudioRole $role): string
    {
        return self::EMAILS[$role->value];
    }
}
