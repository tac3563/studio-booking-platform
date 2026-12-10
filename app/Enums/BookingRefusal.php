<?php

namespace App\Enums;

enum BookingRefusal
{
    case SessionCancelled;
    case SessionStarted;
    case AlreadyBooked;
    case Full;
    case NoCredits;
}
