<?php

namespace App\Queries\Credits;

use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;

/**
 * A member's credits in the current studio: the sum of their ledger entries.
 */
class CreditBalance
{
    public function of(User $user): int
    {
        return (int) CreditLedgerEntry::query()
            ->where('user_id', $user->id)
            ->sum('amount');
    }

    /**
     * The same balance for pages outside a studio's routes, like the public timetable, which have no current studio.
     */
    public function inStudio(Studio $studio, User $user): int
    {
        return (int) CreditLedgerEntry::withoutGlobalScopes()
            ->whereBelongsTo($studio)
            ->where('user_id', $user->id)
            ->sum('amount');
    }

    /**
     * Everyone's balance in one query, keyed by user ID. People with no entries are left out.
     *
     * @return array<int, int>
     */
    public function ofEveryone(): array
    {
        return CreditLedgerEntry::query()
            ->groupBy('user_id')
            ->selectRaw('user_id, sum(amount) as balance')
            ->pluck('balance', 'user_id')
            ->map(fn (mixed $balance): int => (int) $balance)
            ->all();
    }
}
