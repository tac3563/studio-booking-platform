<?php

namespace App\Queries\Timetable;

use App\Models\ClassSession;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * A studio's sessions as the public sees them, for the timetable page and the API.
 *
 * Visitors aren't in the studio, so there's no current studio: queries name it instead.
 */
class PublishedSessions
{
    /**
     * Sessions starting from $from up to, but not including, $until.
     *
     * @return Collection<int, ClassSession>
     */
    public function between(Studio $studio, CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return ClassSession::withoutGlobalScopes()
            ->whereBelongsTo($studio)
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $until)
            ->with([
                'classType' => fn ($query) => $query->withoutGlobalScopes()->select(['id', 'name']),
                'instructor:id,name',
            ])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }
}
