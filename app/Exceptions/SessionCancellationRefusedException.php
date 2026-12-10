<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected reason a studio can't cancel a class. The message is shown to the owner.
 */
class SessionCancellationRefusedException extends RuntimeException
{
    public static function sessionStarted(): self
    {
        return new self(__('This class has already started.'));
    }

    public static function alreadyCancelled(): self
    {
        return new self(__('This class is already cancelled.'));
    }
}
