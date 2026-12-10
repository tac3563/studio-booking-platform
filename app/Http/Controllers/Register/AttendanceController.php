<?php

namespace App\Http\Controllers\Register;

use App\Exceptions\AttendanceRefusedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Register\RecordAttendanceRequest;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    public const OPENS_MINUTES_BEFORE = 60;

    public function update(RecordAttendanceRequest $request, Studio $studio, ClassSession $session, Booking $booking): RedirectResponse
    {
        abort_unless($booking->class_session_id === $session->id, 404);

        try {
            DB::transaction(function () use ($request, $session, $booking): void {
                $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

                // A cancelled booking has given up its place, so it isn't on the register.
                abort_unless($booking->holdsAPlace(), 404);

                if ($session->isCancelled()) {
                    throw AttendanceRefusedException::classCancelled();
                }

                if (now()->lt($session->starts_at->subMinutes(self::OPENS_MINUTES_BEFORE))) {
                    throw AttendanceRefusedException::tooEarly(self::OPENS_MINUTES_BEFORE);
                }

                $booking->update(['status' => $request->status()]);
            });
        } catch (AttendanceRefusedException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('studios.teaching.show', [$studio, $session]);
    }
}
