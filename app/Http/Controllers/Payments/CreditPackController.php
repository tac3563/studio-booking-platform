<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\CreditPackRequest;
use App\Models\CreditPack;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CreditPackController extends Controller
{
    public function index(): Response
    {
        $creditPacks = CreditPack::query()
            ->orderByDesc('active')
            ->orderBy('credits')
            ->orderBy('id')
            ->get()
            ->map(fn (CreditPack $pack): array => [
                'id' => $pack->id,
                'name' => $pack->name,
                'credits' => $pack->credits,
                'price' => $pack->formattedPrice(),
                'active' => $pack->active,
            ]);

        return Inertia::render('studios/credit-packs/Index', [
            'creditPacks' => $creditPacks,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('studios/credit-packs/Create');
    }

    public function store(CreditPackRequest $request, Studio $studio): RedirectResponse
    {
        CreditPack::create($request->packAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Credit pack added.')]);

        return to_route('studios.credit-packs.index', $studio);
    }

    public function edit(Studio $studio, CreditPack $creditPack): Response
    {
        return Inertia::render('studios/credit-packs/Edit', [
            'creditPack' => [
                'id' => $creditPack->id,
                'name' => $creditPack->name,
                'credits' => $creditPack->credits,
                'price' => number_format($creditPack->price_pence / 100, 2, '.', ''),
                'active' => $creditPack->active,
            ],
        ]);
    }

    public function update(CreditPackRequest $request, Studio $studio, CreditPack $creditPack): RedirectResponse
    {
        $creditPack->update($request->packAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Credit pack saved.')]);

        return to_route('studios.credit-packs.index', $studio);
    }
}
