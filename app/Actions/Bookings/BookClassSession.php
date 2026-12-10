<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Exceptions\BookingRefusedException;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\StudioMembership;
use App\Models\User;
use App\Queries\Credits\CreditBalance;
use Illuminate\Support\Facades\DB;

/**
 * Books a member onto a class in the current studio and spends one of their credits.
 * If they were on the class's waitlist, they come off it.
 *
 * Every check and write happens inside one transaction holding row locks, so two people
 * can't both take the last place, and one person can't spend the same credit twice.
 */
class BookClassSession
{
    public function __construct(private CreditBalance $creditBalance) {}

    /**
     * @throws BookingRefusedException
     */
    public function handle(ClassSession $session, User $member): Booking
    {
        return DB::transaction(function () use ($session, $member): Booking {
            // Always lock the membership before the session, so concurrent bookings queue up instead of deadlocking.
            StudioMembership::query()->where('user_id', $member->id)->lockForUpdate()->sole();
            $session = ClassSession::query()->lockForUpdate()->findOrFail($session->id);

            $this->ensureBookable($session, $member);

            $booking = Booking::create([
                'class_session_id' => $session->id,
                'user_id' => $member->id,
                'status' => BookingStatus::Booked,
            ]);

            CreditLedgerEntry::create([
                'user_id' => $member->id,
                'amount' => -1,
                'reason' => CreditReason::Spent,
                'booking_id' => $booking->id,
            ]);

            $session->waitlistEntries()->where('user_id', $member->id)->delete();

            return $booking;
        });
    }

    private function ensureBookable(ClassSession $session, User $member): void
    {
        if ($session->isCancelled()) {
            throw BookingRefusedException::sessionCancelled();
        }

        if ($session->starts_at->isPast()) {
            throw BookingRefusedException::sessionStarted();
        }

        $places = $session->bookings()->whereIn('status', BookingStatus::holdingAPlace());

        if ((clone $places)->where('user_id', $member->id)->exists()) {
            throw BookingRefusedException::alreadyBooked();
        }

        if ($places->count() >= $session->capacity) {
            throw BookingRefusedException::full();
        }

        if ($this->creditBalance->of($member) < 1) {
            throw BookingRefusedException::noCredits();
        }
    }
}
