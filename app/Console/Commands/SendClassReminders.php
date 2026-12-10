<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Mail\ClassReminderMail;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;

#[Signature('bookings:send-reminders')]
#[Description('Email people booked on a class in the next 24 hours, once per booking')]
class SendClassReminders extends Command
{
    public const HOURS_AHEAD = 24;

    public function handle(): int
    {
        $sent = 0;

        // A command has no current studio, so queries name what they need instead of using the scope.
        Booking::withoutGlobalScopes()
            ->where('status', BookingStatus::Booked)
            ->whereNull('reminder_sent_at')
            ->whereHas('session', fn (Builder $query) => $query->withoutGlobalScopes()
                ->whereNull('cancelled_at')
                ->where('starts_at', '>', now())
                ->where('starts_at', '<=', now()->addHours(self::HOURS_AHEAD))
                // Someone who booked within a day of the class has just had a confirmation.
                ->whereRaw('bookings.created_at < class_sessions.starts_at - make_interval(hours => ?)', [self::HOURS_AHEAD]))
            ->with([
                'user:id,name,email',
                'studio:id,name,slug,timezone',
                'session' => fn ($query) => $query->withoutGlobalScopes()->with(['classType' => fn ($query) => $query->withoutGlobalScopes()]),
            ])
            ->chunkById(200, function (Collection $bookings) use (&$sent): void {
                foreach ($bookings as $booking) {
                    $sent += $this->remind($booking) ? 1 : 0;
                }
            });

        $this->info(trans_choice('Sent :count reminder.|Sent :count reminders.', $sent));

        return self::SUCCESS;
    }

    /**
     * Claims the booking before emailing, so two overlapping runs can't both send it.
     */
    private function remind(Booking $booking): bool
    {
        $claimed = Booking::withoutGlobalScopes()
            ->whereKey($booking->id)
            ->whereNull('reminder_sent_at')
            ->update(['reminder_sent_at' => now()]);

        if ($claimed === 0) {
            return false;
        }

        $studio = $booking->studio;

        Mail::to($booking->user)->send(new ClassReminderMail(
            studioName: $studio->name,
            className: $booking->session->classType->name,
            startsAt: $booking->session->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F, H:i'),
            bookingsUrl: route('studios.bookings.index', $studio),
        ));

        return true;
    }
}
