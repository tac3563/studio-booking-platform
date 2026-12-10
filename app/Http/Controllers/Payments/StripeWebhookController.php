<?php

namespace App\Http\Controllers\Payments;

use App\Enums\CreditReason;
use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Http\Controllers\Controller;
use App\Models\CreditLedgerEntry;
use App\Models\Payment;
use App\Models\StripeEvent;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeObject;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * The only place credits are bought. The redirect back from Checkout proves nothing, so
 * credits wait for Stripe's signed event. Each event is recorded in the same transaction
 * as its effect, so a repeated delivery does nothing, and a failure rolls both back for
 * Stripe to retry.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, CurrentStudio $currentStudio): Response
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('services.stripe.webhook_secret'),
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response('Invalid signature.', 400);
        }

        DB::transaction(function () use ($event, $currentStudio): void {
            $isNew = StripeEvent::query()->insertOrIgnore([
                'stripe_event_id' => $event->id,
                'type' => $event->type,
                'created_at' => now(),
            ]) === 1;

            if (! $isNew) {
                return;
            }

            match ($event->type) {
                'checkout.session.completed' => $this->addPurchasedCredits($this->checkoutSession($event), $currentStudio),
                'checkout.session.expired' => $this->markExpired($this->checkoutSession($event)),
                default => null,
            };
        });

        return response('OK');
    }

    private function addPurchasedCredits(StripeObject $checkout, CurrentStudio $currentStudio): void
    {
        // Card payments are paid on completion. Delayed methods aren't offered.
        if ($checkout['payment_status'] !== 'paid') {
            return;
        }

        $payment = $this->lockedPaymentFor($checkout);

        if ($payment === null || $payment->status === PaymentStatus::Paid) {
            return;
        }

        if ($checkout['amount_total'] !== $payment->amount_pence || $checkout['currency'] !== $payment->currency) {
            Log::error('Stripe charged a different amount than the payment expected.', ['payment_id' => $payment->id, 'checkout_session_id' => $checkout['id']]);

            return;
        }

        $currentStudio->set(Studio::findOrFail($payment->studio_id), StudioRole::Owner);

        $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

        CreditLedgerEntry::create([
            'user_id' => $payment->user_id,
            'amount' => $payment->credits,
            'reason' => CreditReason::Purchased,
            'payment_id' => $payment->id,
            'note' => $payment->creditPack->name,
        ]);
    }

    private function markExpired(StripeObject $checkout): void
    {
        $payment = $this->lockedPaymentFor($checkout);

        if ($payment === null || $payment->status !== PaymentStatus::Pending) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Expired]);
    }

    private function lockedPaymentFor(StripeObject $checkout): ?Payment
    {
        $payment = Payment::withoutGlobalScopes()
            ->with(['creditPack' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('stripe_checkout_session_id', $checkout['id'])
            ->lockForUpdate()
            ->first();

        if ($payment === null) {
            Log::warning('Stripe event for an unknown Checkout session.', ['checkout_session_id' => $checkout['id']]);
        }

        return $payment;
    }

    private function checkoutSession(Event $event): StripeObject
    {
        /** @var StripeObject */
        return $event->data['object'];
    }
}
