<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected reason a booking can't be made. The message is shown to the member.
 */
class BookingRefusedException extends RuntimeException
{
    public static function sessionCancelled(): self
    {
        return new self(__('This class has been cancelled.'));
    }

    public static function sessionStarted(): self
    {
        return new self(__('This class has already started.'));
    }

    public static function alreadyBooked(): self
    {
        return new self(__("You're already booked on this class."));
    }

    public static function full(): self
    {
        return new self(__('This class is full.'));
    }

    public static function noCredits(): self
    {
        return new self(__('You need a credit to book this class.'));
    }
}
