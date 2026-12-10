<?php

namespace App\Exceptions;

use App\Enums\BookingRefusal;
use RuntimeException;

/**
 * An expected reason a booking can't be made. The message is shown to the member,
 * and the reason lets the waitlist decide whether to try the next person.
 */
class BookingRefusedException extends RuntimeException
{
    public function __construct(public readonly BookingRefusal $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function sessionCancelled(): self
    {
        return new self(BookingRefusal::SessionCancelled, __('This class has been cancelled.'));
    }

    public static function sessionStarted(): self
    {
        return new self(BookingRefusal::SessionStarted, __('This class has already started.'));
    }

    public static function alreadyBooked(): self
    {
        return new self(BookingRefusal::AlreadyBooked, __("You're already booked on this class."));
    }

    public static function full(): self
    {
        return new self(BookingRefusal::Full, __('This class is full.'));
    }

    public static function noCredits(): self
    {
        return new self(BookingRefusal::NoCredits, __('You need a credit to book this class.'));
    }
}
