<?php

use App\Enums\StudioRole;
use App\Mail\BookingConfirmedMail;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2027-01-13 09:00:00');
});

function confirmationSession(): ClassSession
{
    $studio = Studio::factory()->create(['name' => 'Northside Yoga', 'timezone' => 'Pacific/Auckland', 'cancellation_window_hours' => 12]);
    // 18:30 in Auckland is 05:30 UTC.
    $startsAt = CarbonImmutable::parse('2027-01-15 18:30', 'Pacific/Auckland');

    return ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create([
            'class_type_id' => ClassType::factory()->for($studio)->create(['name' => 'Power Vinyasa'])->id,
        ])->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
    ]);
}

it('emails a confirmation with the time in the studio timezone and the refund deadline', function () {
    $session = confirmationSession();
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 1]);

    $this->actingAs($member)->post(route('studios.sessions.bookings.store', [$studio, $session]));

    Mail::assertQueued(BookingConfirmedMail::class, fn (BookingConfirmedMail $mail) => $mail->hasTo($member->email)
        && $mail->studioName === 'Northside Yoga'
        && $mail->className === 'Power Vinyasa'
        && $mail->startsAt === 'Friday 15 January, 18:30'
        && $mail->refundDeadline === 'Friday 15 January, 06:30'
        && $mail->bookingsUrl === route('studios.bookings.index', $studio));
});

it("doesn't email when the booking is refused", function () {
    $session = confirmationSession();
    $studio = Studio::findOrFail($session->studio_id);

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->post(route('studios.sessions.bookings.store', [$studio, $session]));

    Mail::assertNothingQueued();
});

it('renders the email', function () {
    $mail = new BookingConfirmedMail('Northside Yoga', 'Power Vinyasa', 'Sam Teacher', 'Friday 15 January, 18:30', 'Friday 15 January, 06:30', 'https://example.test/bookings');

    $mail->assertSeeInHtml('Friday 15 January, 18:30')
        ->assertSeeInHtml('with Sam Teacher')
        ->assertSeeInHtml('Cancel before Friday 15 January, 06:30 to get your credit back.')
        ->assertSeeInHtml('https://example.test/bookings');
});
