<?php

namespace App\Http\Controllers\Waitlist;

use App\Enums\BookingStatus;
use App\Exceptions\WaitlistRefusedException;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WaitlistEntryController extends Controller
{
    public function store(Request $request, Studio $studio, ClassSession $session): RedirectResponse
    {
        try {
            $this->join($session, $request->user());
        } catch (WaitlistRefusedException $refused) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $refused->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __("You're on the waitlist. If a place opens, we'll book you and email you.")]);

        return back();
    }

    public function destroy(Request $request, Studio $studio, ClassSession $session): RedirectResponse
    {
        $session->waitlistEntries()->where('user_id', $request->user()->id)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __("You've left the waitlist.")]);

        return back();
    }

    /**
     * Holds the session lock that booking and cancelling take, so a place can't open
     * between checking the class is full and joining its waitlist.
     *
     * @throws WaitlistRefusedException
     */
    private function join(ClassSession $session, User $member): void
    {
        DB::transaction(function () use ($session, $member): void {
            $session = ClassSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->isCancelled() || $session->starts_at->isPast()) {
                throw WaitlistRefusedException::sessionUnavailable();
            }

            $places = $session->bookings()->whereIn('status', BookingStatus::holdingAPlace());

            if ((clone $places)->where('user_id', $member->id)->exists()) {
                throw WaitlistRefusedException::alreadyBooked();
            }

            if ($places->count() < $session->capacity) {
                throw WaitlistRefusedException::notFull();
            }

            WaitlistEntry::firstOrCreate([
                'class_session_id' => $session->id,
                'user_id' => $member->id,
            ]);
        });
    }
}
