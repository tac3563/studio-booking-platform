<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\BookClassSession;
use App\Exceptions\BookingRefusedException;
use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmedMail;
use App\Models\ClassSession;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ClassSessionBookingController extends Controller
{
    public function store(Request $request, Studio $studio, ClassSession $session, BookClassSession $bookClassSession): RedirectResponse
    {
        try {
            $bookClassSession->handle($session, $request->user());
        } catch (BookingRefusedException $refused) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $refused->getMessage()]);

            return back();
        }

        Mail::to($request->user())->send(new BookingConfirmedMail(
            studioName: $studio->name,
            className: $session->classType->name,
            instructorName: $session->instructor?->name,
            startsAt: $session->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F, H:i'),
            refundDeadline: $session->refundDeadline($studio)->setTimezone($studio->timezone)->translatedFormat('l j F, H:i'),
            bookingsUrl: route('studios.bookings.index', $studio),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __("You're booked on :class.", ['class' => $session->classType->name])]);

        return back();
    }
}
