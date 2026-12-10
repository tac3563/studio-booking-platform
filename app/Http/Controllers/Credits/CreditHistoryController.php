<?php

namespace App\Http\Controllers\Credits;

use App\Http\Controllers\Controller;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPack;
use App\Models\Studio;
use App\Queries\Credits\CreditBalance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditHistoryController extends Controller
{
    public const PER_PAGE = 25;

    public function index(Request $request, Studio $studio, CreditBalance $creditBalance): Response
    {
        // Scoped to the current studio, and to the signed-in person, so nobody sees anyone else's credits.
        $entries = CreditLedgerEntry::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE)
            ->through(fn (CreditLedgerEntry $entry): array => [
                'id' => $entry->id,
                'date' => $entry->created_at->setTimezone($studio->timezone)->translatedFormat('j F Y'),
                'reason' => $entry->reason->label(),
                'note' => $entry->note,
                'amount' => $entry->amount,
            ]);

        return Inertia::render('studios/credits/Index', [
            'balance' => $creditBalance->of($request->user()),
            'entries' => $entries->items(),
            'previousPage' => $entries->previousPageUrl(),
            'nextPage' => $entries->nextPageUrl(),
            'creditPacks' => CreditPack::query()
                ->where('active', true)
                ->orderBy('credits')
                ->orderBy('id')
                ->get()
                ->map(fn (CreditPack $pack): array => [
                    'id' => $pack->id,
                    'name' => $pack->name,
                    'credits' => $pack->credits,
                    'price' => $pack->formattedPrice(),
                ]),
            // Stripe sends people back before its webhook may have arrived, so credits can lag a moment.
            'checkoutComplete' => $request->query('checkout') === 'complete',
        ]);
    }
}
