<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use App\Support\DemoAccounts;
use Database\Seeders\DemoStudioSeeder;
use Illuminate\Support\Facades\DB;

// One test, because seeding takes a few seconds.
it('seeds two studios whose bookings, credits and roles add up', function () {
    $this->seed(DemoStudioSeeder::class);

    expect(Studio::pluck('slug')->all())->toEqualCanonicalizing(['harbour-yoga', 'copper-street-pilates'])
        ->and(DB::table('class_sessions')->where('starts_at', '<', now())->count())->toBeGreaterThan(50)
        ->and(DB::table('class_sessions')->where('starts_at', '>=', now())->count())->toBeGreaterThan(50);

    $demoStudio = Studio::where('slug', DemoAccounts::STUDIO_SLUG)->sole();

    foreach (StudioRole::cases() as $role) {
        expect(User::where('email', DemoAccounts::email($role))->sole()->roleIn($demoStudio))->toBe($role);
    }

    $overbooked = DB::table('class_sessions')
        ->join('bookings', 'bookings.class_session_id', '=', 'class_sessions.id')
        ->where('bookings.status', '<>', 'cancelled')
        ->groupBy('class_sessions.id', 'class_sessions.capacity')
        ->havingRaw('count(*) > class_sessions.capacity')
        ->select('class_sessions.id')
        ->get();

    $lowestBalance = DB::table('credit_ledger_entries')
        ->groupBy('studio_id', 'user_id')
        ->selectRaw('sum(amount) as balance')
        ->get()
        ->min('balance');

    expect($overbooked)->toBeEmpty()
        ->and((int) $lowestBalance)->toBeGreaterThanOrEqual(0)
        ->and(DB::table('credit_ledger_entries')->where('reason', 'spent')->count())->toBe(DB::table('bookings')->count());
});
