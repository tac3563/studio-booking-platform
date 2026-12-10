<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected reason a booking can't be cancelled. The message is shown to the member.
 */
class CancellationRefusedException extends RuntimeException
{
    public static function notBooked(): self
    {
        return new self(__('This booking has already been cancelled.'));
    }

    public static function sessionStarted(): self
    {
        return new self(__('This class has already started.'));
    }
}
