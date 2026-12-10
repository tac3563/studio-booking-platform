<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    // Other people's bookings are a 404, so their existence isn't revealed.
    public function cancel(User $user, Booking $booking): Response
    {
        return $booking->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
