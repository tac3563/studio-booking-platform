<?php

namespace App\Http\Controllers\Credits;

use App\Enums\CreditReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Credits\GrantCreditsRequest;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\StudioMembership;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MemberCreditController extends Controller
{
    public function store(GrantCreditsRequest $request, Studio $studio, StudioMembership $member): RedirectResponse
    {
        $amount = $request->integer('amount');

        CreditLedgerEntry::create([
            'user_id' => $member->user_id,
            'amount' => $amount,
            'reason' => CreditReason::Granted,
            'note' => $request->string('note')->trim()->toString() ?: null,
            'created_by_id' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('Gave :count credit to :name.|Gave :count credits to :name.', $amount, ['name' => $member->user->name])]);

        return to_route('studios.members.index', $studio);
    }
}
