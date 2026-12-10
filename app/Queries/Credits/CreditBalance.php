<?php

namespace App\Queries\Credits;

use App\Models\CreditLedgerEntry;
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
}
