<?php

namespace App\Actions\Timetable;

use App\Enums\BookingStatus;
use App\Exceptions\SessionCancellationRefusedException;
use App\Jobs\Bookings\RefundCancelledBooking;
use App\Models\ClassSession;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a class in the current studio. Everyone booked is refunded and emailed by
 * their own queued job, so one failure doesn't stop the rest, and a retry only redoes
 * the one that failed.
 */
class CancelClassSession
{
    /**
     * @return int How many people were booked, and will be refunded.
     *
     * @throws SessionCancellationRefusedException
     */
    public function handle(ClassSession $session): int
    {
        return DB::transaction(function () use ($session): int {
            // The lock booking takes, so nobody can book once this has checked who's booked.
            $session = ClassSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->isCancelled()) {
                throw SessionCancellationRefusedException::alreadyCancelled();
            }

            if ($session->starts_at->isPast()) {
                throw SessionCancellationRefusedException::sessionStarted();
            }

            $session->cancelled_at = now()->toImmutable();
            $session->save();
            $session->waitlistEntries()->delete();

            $bookingIds = $session->bookings()->where('status', BookingStatus::Booked)->pluck('id');

            foreach ($bookingIds as $bookingId) {
                RefundCancelledBooking::dispatch((int) $bookingId)->afterCommit();
            }

            return $bookingIds->count();
        });
    }
}
