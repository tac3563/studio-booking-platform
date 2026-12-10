<?php

namespace App\Http\Controllers\Bookings;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Studio;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request, Studio $studio): Response
    {
        // Scoped to the current studio, and to the signed-in person's own upcoming places.
        $bookings = Booking::query()
            ->where('user_id', $request->user()->id)
            ->where('status', BookingStatus::Booked)
            ->whereHas('session', fn ($query) => $query->where('starts_at', '>', now()))
            ->with(['session.classType:id,name', 'session.instructor:id,name'])
            ->get()
            ->sortBy(fn (Booking $booking) => $booking->session->starts_at)
            ->values()
            ->map(function (Booking $booking) use ($studio): array {
                $session = $booking->session;
                $deadline = $session->refundDeadline($studio)->setTimezone($studio->timezone);

                return [
                    'id' => $booking->id,
                    'classTypeName' => $session->classType->name,
                    'instructorName' => $session->instructor?->name,
                    'date' => $session->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F'),
                    'startsAt' => $session->starts_at->setTimezone($studio->timezone)->format('H:i'),
                    'refundable' => $this->isRefundable($session, $studio),
                    'refundDeadline' => $deadline->translatedFormat('l j F, H:i'),
                ];
            });

        return Inertia::render('studios/bookings/Index', [
            'bookings' => $bookings,
            'cancellationWindowHours' => $studio->cancellation_window_hours,
        ]);
    }

    private function isRefundable(ClassSession $session, Studio $studio): bool
    {
        return now()->lessThan($session->refundDeadline($studio));
    }
}
