<?php

namespace App\Jobs\Bookings;

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Mail\ClassCancelledMail;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Refunds and emails one person whose class the studio cancelled. Safe to retry: a
 * booking that's no longer `booked` has been dealt with, and the ledger allows one
 * refund per booking.
 */
class RefundCancelledBooking implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(public int $bookingId) {}

    public function handle(CurrentStudio $currentStudio): void
    {
        $booking = Booking::withoutGlobalScopes()->find($this->bookingId);

        if ($booking === null) {
            return;
        }

        $studio = Studio::findOrFail($booking->studio_id);
        // Jobs have no current studio. The studio itself is cancelling.
        $currentStudio->set($studio, StudioRole::Owner);

        DB::transaction(function () use ($booking, $studio): void {
            $booking = Booking::query()->with('user')->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::Booked) {
                return;
            }

            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

            CreditLedgerEntry::create([
                'user_id' => $booking->user_id,
                'amount' => 1,
                'reason' => CreditReason::Refunded,
                'booking_id' => $booking->id,
                'note' => __('Class cancelled by the studio'),
            ]);

            $session = ClassSession::query()->with('classType')->findOrFail($booking->class_session_id);

            // Queued only once the refund is saved, so a rolled-back refund sends nothing.
            Mail::to($booking->user)->queue((new ClassCancelledMail(
                studioName: $studio->name,
                className: $session->classType->name,
                startsAt: $session->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F, H:i'),
                timetableUrl: route('timetable.show', $studio),
            ))->afterCommit());
        });
    }
}
