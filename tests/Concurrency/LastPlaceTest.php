<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

// These tests commit real data and book from separate processes, because a row lock only matters between two connections.
function lastPlaceSession(): ClassSession
{
    return ClassSession::factory()->create([
        'capacity' => 1,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
    ]);
}

function memberWithOneCredit(ClassSession $session): User
{
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 1]);

    return $member;
}

/**
 * @return array<string, string>
 */
function databaseEnv(): array
{
    $connection = config('database.connections.pgsql');

    return [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_URL' => '',
        'DB_HOST' => (string) $connection['host'],
        'DB_PORT' => (string) $connection['port'],
        'DB_DATABASE' => (string) $connection['database'],
        'DB_USERNAME' => (string) $connection['username'],
        'DB_PASSWORD' => (string) $connection['password'],
    ];
}

function bookInAnotherProcess(ClassSession $session, User $member, float $startAt): InvokedProcess
{
    return Process::env(databaseEnv())->start([PHP_BINARY, base_path('tests/Concurrency/book-session.php'), (string) $session->id, (string) $member->id, (string) $startAt]);
}

it('gives the last place to only one of two people booking at once', function () {
    $session = lastPlaceSession();
    $first = memberWithOneCredit($session);
    $second = memberWithOneCredit($session);
    $startAt = microtime(true) + 1.5;

    $results = collect([
        bookInAnotherProcess($session, $first, $startAt),
        bookInAnotherProcess($session, $second, $startAt),
    ])->map(fn ($process) => $process->wait()->output());

    expect($results->sort()->values()->all())->toBe(['booked', 'refused: This class is full.'])
        ->and(Booking::withoutGlobalScopes()->where('status', BookingStatus::Booked)->count())->toBe(1)
        ->and(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Spent)->count())->toBe(1);
});

it('makes a second booking wait for the first, then sees the class is full', function () {
    $session = lastPlaceSession();
    $first = memberWithOneCredit($session);
    $second = memberWithOneCredit($session);

    // Play the first booking by hand: lock the session, then hold the transaction open.
    DB::beginTransaction();
    ClassSession::withoutGlobalScopes()->lockForUpdate()->findOrFail($session->id);

    $waiting = bookInAnotherProcess($session, $second, microtime(true));
    usleep(700_000);

    expect($waiting->running())->toBeTrue();

    Booking::factory()->for($session, 'session')->create(['user_id' => $first->id]);
    DB::commit();

    expect($waiting->wait()->output())->toBe('refused: This class is full.');
});
