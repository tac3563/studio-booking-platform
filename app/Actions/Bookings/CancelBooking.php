<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Exceptions\CancellationRefusedException;
use App\Jobs\Waitlist\FillPlacesFromWaitlist;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a member's booking. Before the studio's cancellation window the credit is
 * refunded; inside it, the studio keeps the credit. The freed place goes to the waitlist.
 */
class CancelBooking
{
    /**
     * @return bool Whether the credit was refunded.
     *
     * @throws CancellationRefusedException
     */
    public function handle(Booking $booking, Studio $studio): bool
    {
        return DB::transaction(function () use ($booking, $studio): bool {
            // Locks the session as booking does, so a cancel and a booking for the same class take turns.
            $session = ClassSession::query()->lockForUpdate()->findOrFail($booking->class_session_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::Booked) {
                throw CancellationRefusedException::notBooked();
            }

            if ($session->starts_at->isPast()) {
                throw CancellationRefusedException::sessionStarted();
            }

            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
            FillPlacesFromWaitlist::dispatch($session->id)->afterCommit();

            if (now()->greaterThanOrEqualTo($session->refundDeadline($studio))) {
                return false;
            }

            CreditLedgerEntry::create([
                'user_id' => $booking->user_id,
                'amount' => 1,
                'reason' => CreditReason::Refunded,
                'booking_id' => $booking->id,
            ]);

            return true;
        });
    }
}
