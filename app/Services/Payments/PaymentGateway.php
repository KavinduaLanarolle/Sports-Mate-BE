<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * A payment provider. The app never talks to a provider directly; it asks the
 * gateway for a hosted checkout and trusts only a verified notification.
 */
interface PaymentGateway
{
    public function name(): string;

    /** Where and what to POST to start a hosted checkout for this payment. */
    public function checkout(Payment $payment): CheckoutForm;

    /** Verify a server-to-server notification. Returns null when the signature is not valid. */
    public function verifyNotification(Request $request): ?PaymentResult;
}
