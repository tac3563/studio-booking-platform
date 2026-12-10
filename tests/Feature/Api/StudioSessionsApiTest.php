<?php

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

function apiSessionAt(Studio $studio, string $localStart, ?string $name = null): ClassSession
{
    $schedule = ClassSchedule::factory()->for($studio)->create([
        'class_type_id' => ClassType::factory()->for($studio)->create($name === null ? [] : ['name' => $name])->id,
    ]);
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->for($schedule, 'schedule')->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addMinutes(75),
        'capacity' => 22,
    ]);
}

it("lists a studio's sessions for the next week by default", function () {
    $studio = Studio::factory()->create(['name' => 'Northside Yoga', 'slug' => 'northside-yoga', 'timezone' => 'Europe/London']);
    $session = apiSessionAt($studio, '2027-01-13 18:30', 'Power Vinyasa');
    apiSessionAt($studio, '2027-01-19 23:00');
    apiSessionAt($studio, '2027-01-20 07:00');
    apiSessionAt($studio, '2027-01-12 18:30');
    apiSessionAt(Studio::factory()->create(), '2027-01-14 18:30');

    $this->getJson('/api/studios/northside-yoga/sessions')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0', [
            'id' => $session->id,
            'class_type' => ['id' => $session->class_type_id, 'name' => 'Power Vinyasa'],
            'instructor' => ['id' => $session->instructor_id, 'name' => $session->instructor->name],
            'starts_at' => '2027-01-13T18:30:00+00:00',
            'ends_at' => '2027-01-13T19:45:00+00:00',
            'capacity' => 22,
            'places_left' => 22,
            'cancelled' => false,
        ])
        ->assertJsonPath('meta', [
            'studio' => ['name' => 'Northside Yoga', 'slug' => 'northside-yoga', 'timezone' => 'Europe/London'],
            'from' => '2027-01-13',
            'to' => '2027-01-19',
        ]);
});

it('returns times in UTC whatever the studio timezone', function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    apiSessionAt($studio, '2027-01-14 07:00');

    $this->getJson("/api/studios/{$studio->slug}/sessions")
        ->assertJsonPath('data.0.starts_at', '2027-01-13T18:00:00+00:00');
});

it('lists the dates asked for, including the last day', function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    apiSessionAt($studio, '2027-02-01 09:00');
    apiSessionAt($studio, '2027-02-03 21:00');
    apiSessionAt($studio, '2027-02-04 09:00');

    $this->getJson("/api/studios/{$studio->slug}/sessions?from=2027-02-01&to=2027-02-03")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.from', '2027-02-01')
        ->assertJsonPath('meta.to', '2027-02-03');
});

it('filters by class type and instructor', function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $vinyasa = apiSessionAt($studio, '2027-01-14 09:00', 'Vinyasa');
    $yin = apiSessionAt($studio, '2027-01-14 18:00', 'Yin');

    $this->getJson("/api/studios/{$studio->slug}/sessions?class_type={$vinyasa->class_type_id}")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $vinyasa->id);

    $this->getJson("/api/studios/{$studio->slug}/sessions?instructor={$yin->instructor_id}")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $yin->id);
});

it('rejects ranges it cannot serve', function (string $query, string $field) {
    $studio = Studio::factory()->create();

    $this->getJson("/api/studios/{$studio->slug}/sessions?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'bad date' => ['from=next-week', 'from'],
    'impossible date' => ['from=2027-02-30', 'from'],
    'backwards' => ['from=2027-02-10&to=2027-02-01', 'to'],
    'too long' => ['from=2027-01-01&to=2027-02-01', 'to'],
    'bad filter' => ['class_type=yoga', 'class_type'],
]);

it('allows up to 31 days', function () {
    $studio = Studio::factory()->create();

    $this->getJson("/api/studios/{$studio->slug}/sessions?from=2027-01-01&to=2027-01-31")->assertOk();
});

it('gives a JSON 404 for a studio that does not exist', function () {
    $this->get('/api/studios/nowhere/sessions')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it("uses the studio's own midnight for the dates asked for", function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    apiSessionAt($studio, '2027-02-01 07:00');
    apiSessionAt($studio, '2027-02-02 07:00');

    $this->getJson("/api/studios/{$studio->slug}/sessions?from=2027-02-01&to=2027-02-01")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.starts_at', '2027-01-31T18:00:00+00:00');
});
