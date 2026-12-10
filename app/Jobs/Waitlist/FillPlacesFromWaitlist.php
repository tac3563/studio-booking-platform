<?php

namespace App\Jobs\Waitlist;

use App\Actions\Bookings\BookClassSession;
use App\Enums\BookingRefusal;
use App\Enums\StudioRole;
use App\Exceptions\BookingRefusedException;
use App\Mail\BookedFromWaitlistMail;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\WaitlistEntry;
use App\Support\CurrentStudio;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Books people from a class's waitlist, in order, until it's full again. People without
 * a credit are skipped but stay on the list, in case they buy one before a later place.
 *
 * Each booking goes through BookClassSession and its locks, so running this twice at
 * once, or again after a failure, can't overbook the class or book anyone twice.
 */
class FillPlacesFromWaitlist implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $sessionId) {}

    public function handle(BookClassSession $bookClassSession, CurrentStudio $currentStudio): void
    {
        $session = ClassSession::withoutGlobalScopes()->find($this->sessionId);

        if ($session === null || $session->isCancelled() || $session->starts_at->isPast()) {
            return;
        }

        $studio = Studio::findOrFail($session->studio_id);
        // Jobs have no current studio. The studio itself is the one making these bookings.
        $currentStudio->set($studio, StudioRole::Owner);

        $entries = $session->waitlistEntries()->inQueueOrder()->with('user')->get();

        foreach ($entries as $entry) {
            try {
                $bookClassSession->handle($session, $entry->user);
            } catch (BookingRefusedException $refused) {
                if ($refused->reason === BookingRefusal::NoCredits) {
                    continue;
                }

                if ($refused->reason === BookingRefusal::AlreadyBooked) {
                    $entry->delete();

                    continue;
                }

                return;
            }

            $this->tellTheyAreBooked($entry, $session, $studio);
        }
    }

    private function tellTheyAreBooked(WaitlistEntry $entry, ClassSession $session, Studio $studio): void
    {
        Mail::to($entry->user)->send(new BookedFromWaitlistMail(
            studioName: $studio->name,
            className: $session->classType->name,
            startsAt: $session->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F, H:i'),
            bookingsUrl: route('studios.bookings.index', $studio),
        ));
    }
}
