<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Jobs\Timetable\GenerateClassSessions;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\DemoAccounts;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Two fictional studios with a few weeks of history and a busy timetable ahead, so every
 * page has something to show. Bookings, credits and payments add up as they would in
 * real use: each booking spends a credit, and members buy a pack when they run out.
 */
class DemoStudioSeeder extends Seeder
{
    private const WEEKS_OF_HISTORY = 4;

    private const MEMBERS_PER_STUDIO = 30;

    /**
     * @var array<int, int> Credit balance per user ID, per studio being seeded.
     */
    private array $balances = [];

    /**
     * @var array<int, CarbonImmutable> When each user joined the studio being seeded.
     */
    private array $joinedAt = [];

    public function run(): void
    {
        // The same data on every run, so the demo reads the same each time it's reset.
        fake()->seed(2026);
        mt_srand(2026);

        $hannah = $this->user('Hannah Reid', DemoAccounts::email(StudioRole::Owner));
        $leo = $this->user('Leo Martin', DemoAccounts::email(StudioRole::Instructor));
        $priya = $this->user('Priya Shah', DemoAccounts::email(StudioRole::Member));

        $this->seedStudio(
            name: 'Harbour Yoga',
            timezone: 'Europe/London',
            owner: $hannah,
            instructors: [$leo, $this->user('Ana Costa', 'ana@harbour-yoga.example')],
            members: [$priya],
            classTypes: [
                ['Vinyasa Flow', 60, 16, 'A strong, flowing class linking breath and movement.'],
                ['Yin', 75, 12, 'Long, quiet holds to release deep tension.'],
                ['Hatha Basics', 60, 14, 'Foundations for newcomers, taken slowly.'],
                ['Power Yoga', 45, 18, 'A fast lunchtime class to build strength.'],
            ],
            // [class type index, instructor index, ISO weekday, local time]
            schedule: [
                [0, 0, 1, '07:00'], [3, 1, 1, '12:30'], [0, 1, 1, '18:30'],
                [2, 0, 2, '18:00'], [1, 1, 2, '19:30'],
                [0, 0, 3, '07:00'], [3, 0, 3, '12:30'], [1, 1, 3, '19:30'],
                [2, 1, 4, '18:00'], [0, 0, 4, '19:30'],
                [3, 1, 5, '12:30'], [0, 0, 6, '09:30'], [1, 1, 7, '17:00'],
            ],
            packs: [['Drop-in', 1, 1400], ['5-class pack', 5, 6000], ['10-class pack', 10, 11000]],
        );

        $this->seedStudio(
            name: 'Copper Street Pilates',
            timezone: 'America/New_York',
            owner: $this->user('Marcus Bell', 'marcus@copper-street.example'),
            instructors: [$this->user('June Park', 'june@copper-street.example')],
            // Priya belongs to both studios, to show one account seeing each studio's own data.
            members: [$priya],
            classTypes: [
                ['Mat Pilates', 50, 12, 'Core strength on the mat, all levels.'],
                ['Reformer', 50, 8, 'Spring resistance on the reformer.'],
                ['Barre', 45, 14, 'Ballet-inspired strength and balance.'],
            ],
            schedule: [
                [0, 0, 1, '06:30'], [1, 0, 1, '18:00'], [2, 0, 2, '12:00'],
                [1, 0, 3, '07:00'], [0, 0, 3, '18:30'], [2, 0, 4, '17:30'],
                [1, 0, 5, '07:00'], [0, 0, 6, '10:00'],
            ],
            packs: [['Drop-in', 1, 2500], ['10-class pack', 10, 22000]],
        );
    }

    /**
     * @param  list<User>  $instructors
     * @param  list<User>  $members
     * @param  list<array{0: string, 1: int, 2: int, 3: string}>  $classTypes
     * @param  list<array{0: int, 1: int, 2: int, 3: string}>  $schedule
     * @param  list<array{0: string, 1: int, 2: int}>  $packs
     */
    private function seedStudio(string $name, string $timezone, User $owner, array $instructors, array $members, array $classTypes, array $schedule, array $packs): void
    {
        $this->balances = [];
        $this->joinedAt = [];
        $now = CarbonImmutable::now();
        $historyStart = $now->subWeeks(self::WEEKS_OF_HISTORY)->setTimezone($timezone)->startOfDay();

        $studio = Studio::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'timezone' => $timezone,
            'cancellation_window_hours' => 12,
        ]);

        $this->join($studio, $owner, StudioRole::Owner, $historyStart->subWeeks(4));
        foreach ($instructors as $instructor) {
            $this->join($studio, $instructor, StudioRole::Instructor, $historyStart->subWeeks(4));
        }

        $everyone = collect($members)
            ->concat(User::factory()->count(self::MEMBERS_PER_STUDIO - count($members))->create())
            // Most joined before the history starts; a few joined recently, so the overview has new members.
            ->each(fn (User $member, int $index) => $this->join($studio, $member, StudioRole::Member, $index < self::MEMBERS_PER_STUDIO - 5
                ? $this->randomTimeBetween($historyStart->subWeeks(8), $historyStart)
                : $this->randomTimeBetween($now->subDays(10), $now->subHour())));

        $types = collect($classTypes)->map(fn (array $type): ClassType => ClassType::create([
            'studio_id' => $studio->id,
            'name' => $type[0],
            'duration_minutes' => $type[1],
            'capacity' => $type[2],
            'description' => $type[3],
        ]));

        $creditPacks = collect($packs)->map(fn (array $pack): CreditPack => CreditPack::create([
            'studio_id' => $studio->id,
            'name' => $pack[0],
            'credits' => $pack[1],
            'price_pence' => $pack[2],
        ]));

        $schedules = collect($schedule)->map(fn (array $slot): ClassSchedule => ClassSchedule::create([
            'studio_id' => $studio->id,
            'class_type_id' => $types[$slot[0]]->id,
            'instructor_id' => $instructors[$slot[1]]->id,
            'weekday' => $slot[2],
            'starts_at' => $slot[3],
            'starts_on' => $historyStart->toDateString(),
        ]));

        $this->createPastClasses($studio, $schedules, $types, $historyStart, $now);
        GenerateClassSessions::dispatchSync($studio->id);

        $topUpPack = $creditPacks->sortByDesc('credits')->first();

        ClassSession::withoutGlobalScopes()
            ->where('studio_id', $studio->id)
            ->orderBy('starts_at')
            ->get()
            ->each(fn (ClassSession $session) => $this->fillClass($studio, $session, $everyone, $topUpPack, $now));
    }

    /**
     * The generator only creates classes from today, so the weeks of history are made here.
     *
     * @param  Collection<int, ClassSchedule>  $schedules
     * @param  Collection<int, ClassType>  $types
     */
    private function createPastClasses(Studio $studio, Collection $schedules, Collection $types, CarbonImmutable $historyStart, CarbonImmutable $now): void
    {
        foreach ($schedules as $schedule) {
            /** @var ClassType $type */
            $type = $types->firstWhere('id', $schedule->class_type_id);
            $day = $historyStart->addDays(($schedule->weekday - $historyStart->dayOfWeekIso + 7) % 7);

            for (; $day->lt($now); $day = $day->addWeek()) {
                $startsAt = CarbonImmutable::parse($day->toDateString().' '.$schedule->starts_at, $studio->timezone);

                if ($startsAt->gte($now)) {
                    continue;
                }

                ClassSession::create([
                    'studio_id' => $studio->id,
                    'class_schedule_id' => $schedule->id,
                    'class_type_id' => $type->id,
                    'instructor_id' => $schedule->instructor_id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes($type->duration_minutes),
                    'capacity' => $type->capacity,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $members
     */
    private function fillClass(Studio $studio, ClassSession $session, Collection $members, CreditPack $topUpPack, CarbonImmutable $now): void
    {
        $hasRun = $session->starts_at->lt($now);
        // Further ahead is emptier, as it would be. About one class in six is full.
        $daysAway = max(0, $now->diffInDays($session->starts_at, false));
        $full = mt_rand(1, 6) === 1;
        $fill = $full ? 1.0 : max(0.15, mt_rand(55, 95) / 100 - $daysAway * 0.025);
        $places = min($session->capacity, (int) round($session->capacity * $fill));

        // Only people who had joined by then could book.
        $people = $members
            ->filter(fn (User $member): bool => $this->joinedAt[$member->id]->lt($session->starts_at->subHours(2)))
            ->shuffle()
            ->values();

        foreach ($people->take($places) as $member) {
            $bookedAt = $this->randomTimeBetween(
                max($session->starts_at->subDays(10), $this->joinedAt[$member->id]),
                min($session->starts_at->subHour(), $now->subMinute()),
            );
            $status = ! $hasRun ? BookingStatus::Booked : (mt_rand(1, 8) === 1 ? BookingStatus::NoShow : BookingStatus::Attended);

            $this->spendCredit($studio, $member, $session, $status, $bookedAt, $topUpPack);
        }

        if ($full && ! $hasRun) {
            foreach ($people->slice($places, 2) as $waiting) {
                (new WaitlistEntry)->forceFill([
                    'studio_id' => $studio->id,
                    'class_session_id' => $session->id,
                    'user_id' => $waiting->id,
                    'created_at' => $now->subHours(mt_rand(1, 48)),
                ])->save();
            }
        }
    }

    private function spendCredit(Studio $studio, User $member, ClassSession $session, BookingStatus $status, CarbonImmutable $bookedAt, CreditPack $topUpPack): void
    {
        if (($this->balances[$member->id] ?? 0) === 0) {
            $this->buyPack($studio, $member, $topUpPack, $bookedAt->subMinutes(mt_rand(5, 600)));
        }

        $booking = (new Booking)->forceFill([
            'studio_id' => $studio->id,
            'class_session_id' => $session->id,
            'user_id' => $member->id,
            'status' => $status,
            'created_at' => $bookedAt,
            'updated_at' => $bookedAt,
        ]);
        $booking->save();

        $this->ledger($studio, $member, -1, CreditReason::Spent, $bookedAt, bookingId: $booking->id);
    }

    private function buyPack(Studio $studio, User $member, CreditPack $pack, CarbonImmutable $paidAt): void
    {
        $payment = (new Payment)->forceFill([
            'studio_id' => $studio->id,
            'user_id' => $member->id,
            'credit_pack_id' => $pack->id,
            'stripe_checkout_session_id' => 'cs_demo_'.Str::random(24),
            'status' => PaymentStatus::Paid,
            'credits' => $pack->credits,
            'amount_pence' => $pack->price_pence,
            'currency' => CreditPack::CURRENCY,
            'paid_at' => $paidAt,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);
        $payment->save();

        $this->ledger($studio, $member, $pack->credits, CreditReason::Purchased, $paidAt, paymentId: $payment->id, note: $pack->name);
    }

    private function ledger(Studio $studio, User $member, int $amount, CreditReason $reason, CarbonImmutable $at, ?int $bookingId = null, ?int $paymentId = null, ?string $note = null): void
    {
        (new CreditLedgerEntry)->forceFill([
            'studio_id' => $studio->id,
            'user_id' => $member->id,
            'amount' => $amount,
            'reason' => $reason,
            'booking_id' => $bookingId,
            'payment_id' => $paymentId,
            'note' => $note,
            'created_at' => $at,
        ])->save();

        $this->balances[$member->id] = ($this->balances[$member->id] ?? 0) + $amount;
    }

    private function join(Studio $studio, User $user, StudioRole $role, CarbonImmutable $at): void
    {
        $studio->members()->attach($user, ['role' => $role->value, 'created_at' => $at, 'updated_at' => $at]);
        $this->joinedAt[$user->id] = $at;
    }

    private function user(string $name, string $email): User
    {
        return User::factory()->create(['name' => $name, 'email' => $email]);
    }

    private function randomTimeBetween(CarbonImmutable $from, CarbonImmutable $until): CarbonImmutable
    {
        if ($until->lte($from)) {
            return $until;
        }

        return $from->addSeconds(mt_rand(0, (int) $from->diffInSeconds($until)));
    }
}
