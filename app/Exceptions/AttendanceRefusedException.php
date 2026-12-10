<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected reason attendance can't be recorded. The message is shown to the instructor.
 */
class AttendanceRefusedException extends RuntimeException
{
    public static function classCancelled(): self
    {
        return new self(__('This class was cancelled.'));
    }

    public static function tooEarly(int $minutes): self
    {
        return new self(trans_choice('The register opens :count minute before the class.|The register opens :count minutes before the class.', $minutes, ['count' => $minutes]));
    }
}
