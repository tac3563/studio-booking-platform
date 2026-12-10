<?php

namespace App\Http\Controllers\Payments;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\Studio;
use App\Services\Stripe\StripeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\Response;

class CreditPackCheckoutController extends Controller
{
    public function store(Request $request, Studio $studio, CreditPack $creditPack, StripeCheckout $stripeCheckout): Response
    {
        if (! $creditPack->active) {
            abort(404);
        }

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'credit_pack_id' => $creditPack->id,
            'status' => PaymentStatus::Pending,
            'credits' => $creditPack->credits,
            'amount_pence' => $creditPack->price_pence,
            'currency' => CreditPack::CURRENCY,
        ]);

        try {
            $checkout = $stripeCheckout->start(
                $payment,
                __(':pack at :studio', ['pack' => $creditPack->name, 'studio' => $studio->name]),
                route('studios.credits.index', ['studio' => $studio, 'checkout' => 'complete']),
                route('studios.credits.index', $studio),
            );
        } catch (ApiErrorException $exception) {
            Log::warning('Stripe Checkout could not be started.', ['payment_id' => $payment->id, 'error' => $exception->getMessage()]);
            Inertia::flash('toast', ['type' => 'error', 'message' => __("We couldn't start the payment. Please try again.")]);

            return back();
        }

        $payment->update(['stripe_checkout_session_id' => $checkout['id']]);

        return Inertia::location($checkout['url']);
    }
}
