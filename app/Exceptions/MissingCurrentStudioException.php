<?php

namespace App\Exceptions;

use RuntimeException;

class MissingCurrentStudioException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Studio data was queried with no current studio set. Set one with CurrentStudio, or remove the studio scope explicitly.');
    }
}
