<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\CancelBooking;
use App\Exceptions\CancellationRefusedException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BookingCancellationController extends Controller
{
    public function store(Studio $studio, Booking $booking, CancelBooking $cancelBooking): RedirectResponse
    {
        try {
            $refunded = $cancelBooking->handle($booking, $studio);
        } catch (CancellationRefusedException $refused) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $refused->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $refunded
            ? __('Booking cancelled. Your credit has been refunded.')
            : __("Booking cancelled. It was inside the cancellation window, so the credit isn't refunded.")]);

        return back();
    }
}
