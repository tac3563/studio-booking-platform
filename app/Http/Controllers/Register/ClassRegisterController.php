<?php

namespace App\Http\Controllers\Register;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Studio;
use Inertia\Inertia;
use Inertia\Response;

class ClassRegisterController extends Controller
{
    public function show(Studio $studio, ClassSession $session): Response
    {
        $session->load(['classType:id,name', 'instructor:id,name']);

        $bookings = $session->bookings()
            ->whereIn('status', BookingStatus::holdingAPlace())
            ->with('user:id,name')
            ->get()
            ->sortBy(fn (Booking $booking): string => mb_strtolower($booking->user->name))
            ->values()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'name' => $booking->user->name,
                'status' => $booking->status->value,
            ]);

        $startsAt = $session->starts_at->setTimezone($studio->timezone);

        return Inertia::render('studios/teaching/Show', [
            'session' => [
                'id' => $session->id,
                'classTypeName' => $session->classType->name,
                'instructorName' => $session->instructor?->name,
                'day' => $startsAt->translatedFormat('l j F'),
                'startsAt' => $startsAt->format('H:i'),
                'capacity' => $session->capacity,
                'cancelled' => $session->isCancelled(),
                'registerOpen' => now()->gte($session->starts_at->subMinutes(AttendanceController::OPENS_MINUTES_BEFORE)),
            ],
            'opensMinutesBefore' => AttendanceController::OPENS_MINUTES_BEFORE,
            'bookings' => $bookings,
        ]);
    }
}
