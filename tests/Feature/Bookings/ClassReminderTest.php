<?php

use App\Mail\ClassReminderMail;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

/**
 * A booking made on 10 January for a class at the given UTC time.
 */
function bookingFor(string $startsAtUtc, array $sessionAttributes = [], string $timezone = 'Europe/London'): Booking
{
    Carbon::setTestNow('2027-01-10 09:00:00');
    $studio = Studio::factory()->create(['name' => 'Northside Yoga', 'timezone' => $timezone]);
    $startsAt = CarbonImmutable::parse($startsAtUtc, 'UTC');
    $session = ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create([
            'class_type_id' => ClassType::factory()->for($studio)->create(['name' => 'Power Vinyasa'])->id,
        ])->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
        ...$sessionAttributes,
    ]);

    return Booking::factory()->for($session, 'session')->create();
}

it('reminds people booked on a class in the next 24 hours', function () {
    $booking = bookingFor('2027-01-14 05:30', timezone: 'Pacific/Auckland');
    Carbon::setTestNow('2027-01-13 06:00:00');

    $this->artisan('bookings:send-reminders')->assertSuccessful();

    Mail::assertQueued(ClassReminderMail::class, fn (ClassReminderMail $mail) => $mail->hasTo($booking->user->email)
        && $mail->className === 'Power Vinyasa'
        && $mail->startsAt === 'Thursday 14 January, 18:30');
    expect($booking->fresh()->reminder_sent_at)->not->toBeNull();
});

it('reminds each booking once, however often it runs', function () {
    bookingFor('2027-01-14 05:30');
    Carbon::setTestNow('2027-01-13 06:00:00');

    $this->artisan('bookings:send-reminders');
    $this->artisan('bookings:send-reminders');

    Mail::assertQueuedCount(1);
});

it("doesn't remind", function (Closure $setUp) {
    $setUp();

    $this->artisan('bookings:send-reminders');

    Mail::assertNothingQueued();
})->with([
    'more than a day ahead' => [function () {
        bookingFor('2027-01-14 05:30');
        Carbon::setTestNow('2027-01-13 05:29:00');
    }],
    'after the class started' => [function () {
        bookingFor('2027-01-14 05:30');
        Carbon::setTestNow('2027-01-14 05:31:00');
    }],
    'cancelled bookings' => [function () {
        $booking = bookingFor('2027-01-14 05:30');
        Booking::withoutGlobalScopes()->whereKey($booking->id)->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        Carbon::setTestNow('2027-01-13 06:00:00');
    }],
    'cancelled classes' => [function () {
        bookingFor('2027-01-14 05:30', ['cancelled_at' => '2027-01-11 09:00:00+00']);
        Carbon::setTestNow('2027-01-13 06:00:00');
    }],
    'bookings made within a day of the class' => [function () {
        bookingFor('2027-01-10 20:00');
        Carbon::setTestNow('2027-01-10 10:00:00');
    }],
]);

it('renders the email', function () {
    (new ClassReminderMail('Northside Yoga', 'Power Vinyasa', 'Thursday 14 January, 18:30', 'https://example.test/bookings'))
        ->assertSeeInHtml('Thursday 14 January, 18:30')
        ->assertSeeInHtml("You're booked on Power Vinyasa:", false)
        ->assertSeeInHtml('https://example.test/bookings');
});

it('runs every hour', function () {
    $reminders = collect(app(Schedule::class)->events())
        ->sole(fn ($event) => str_contains((string) $event->command, 'bookings:send-reminders'));

    expect($reminders->expression)->toBe('0 * * * *');
});
