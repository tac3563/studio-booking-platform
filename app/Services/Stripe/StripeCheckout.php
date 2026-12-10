<?php

namespace App\Services\Stripe;

use App\Models\Payment;
use Stripe\StripeClient;

/**
 * Starts a Stripe Checkout session for a pending payment. Kept apart from the controller
 * so tests can replace it, and nothing else talks to Stripe's API.
 */
class StripeCheckout
{
    public function __construct(private readonly StripeClient $stripe) {}

    /**
     * @return array{id: string, url: string}
     */
    public function start(Payment $payment, string $productName, string $successUrl, string $cancelUrl): array
    {
        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $payment->user->email,
            'client_reference_id' => (string) $payment->id,
            'metadata' => ['payment_id' => (string) $payment->id],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $payment->currency,
                    'unit_amount' => $payment->amount_pence,
                    'product_data' => ['name' => $productName],
                ],
            ]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ], ['idempotency_key' => 'payment-'.$payment->id]);

        return ['id' => $session->id, 'url' => (string) $session->url];
    }
}
