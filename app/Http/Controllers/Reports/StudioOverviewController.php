<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\CreditPack;
use App\Models\Studio;
use App\Queries\Reports\FillByClassType;
use App\Queries\Reports\StudioWeekSummary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

class StudioOverviewController extends Controller
{
    public const FILL_WEEKS = 4;

    public function index(Studio $studio, StudioWeekSummary $studioWeekSummary, FillByClassType $fillByClassType): Response
    {
        $now = CarbonImmutable::now();
        $week = $studioWeekSummary->for($studio, $now);

        return Inertia::render('studios/overview/Index', [
            'week' => [
                'label' => __('Week of :date', ['date' => $week['weekStart']->translatedFormat('j F')]),
                'classes' => $week['classes'],
                'placesBooked' => $week['placesBooked'],
                'capacity' => $week['capacity'],
                // Whole percent, or null with no classes so the page doesn't show 0% full.
                'percentFull' => $week['capacity'] > 0 ? (int) round($week['placesBooked'] / $week['capacity'] * 100) : null,
                'sales' => [
                    'count' => $week['sales']['count'],
                    'credits' => $week['sales']['credits'],
                    'total' => (string) Number::currency($week['sales']['pence'] / 100, in: strtoupper(CreditPack::CURRENCY), locale: 'en_GB'),
                ],
                'newMembers' => $week['newMembers'],
            ],
            // Classes that have already run, so the fill is final rather than still filling up.
            'fillByClassType' => array_map(fn (array $row): array => [
                ...$row,
                'percentFull' => (int) round($row['placesBooked'] / $row['capacity'] * 100),
            ], $fillByClassType->between($studio, $now->subWeeks(self::FILL_WEEKS), $now)),
            'fillWeeks' => self::FILL_WEEKS,
        ]);
    }
}
