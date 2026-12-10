<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected reason someone can't join a waitlist. The message is shown to the member.
 */
class WaitlistRefusedException extends RuntimeException
{
    public static function sessionUnavailable(): self
    {
        return new self(__('This class has started or been cancelled.'));
    }

    public static function alreadyBooked(): self
    {
        return new self(__("You're already booked on this class."));
    }

    public static function notFull(): self
    {
        return new self(__('A place is free, so you can book it now.'));
    }
}
