<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * PayHere hosted checkout (https://support.payhere.lk/api-&-mobile-sdk/checkout-api).
 * Not yet enabled: set PAYMENT_DRIVER=payhere and the PAYHERE_* keys once a
 * merchant account exists, then verify the hash rules against PayHere's
 * current docs in sandbox before going live.
 */
class PayHereGateway implements PaymentGateway
{
    public function __construct(
        private readonly string $merchantId,
        private readonly string $merchantSecret,
        private readonly bool $sandbox = true,
    ) {}

    public function name(): string
    {
        return 'payhere';
    }

    private function secretHash(): string
    {
        return strtoupper(md5($this->merchantSecret));
    }

    public function checkout(Payment $payment): CheckoutForm
    {
        $booking = $payment->booking()->with(['user', 'court.venue'])->first();
        $amount = number_format($payment->amount, 2, '.', '');
        $hash = strtoupper(md5($this->merchantId.$payment->order_id.$amount.$payment->currency.$this->secretHash()));
        $user = $booking->user;

        return new CheckoutForm(
            $this->sandbox ? 'https://sandbox.payhere.lk/pay/checkout' : 'https://www.payhere.lk/pay/checkout',
            [
                'merchant_id' => $this->merchantId,
                'return_url' => route('payments.return', $payment->order_id),
                'cancel_url' => route('payments.return', $payment->order_id),
                'notify_url' => route('payments.notify', 'payhere'),
                'order_id' => $payment->order_id,
                'items' => $booking->court->venue->name.' · '.$booking->court->name,
                'currency' => $payment->currency,
                'amount' => $amount,
                'first_name' => $user->name ?: 'Player',
                'last_name' => '',
                'email' => $user->email ?: 'player@sportsmate.lk',
                'phone' => $user->phone ?: '',
                'address' => '',
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'hash' => $hash,
            ],
        );
    }

    public function verifyNotification(Request $request): ?PaymentResult
    {
        $expected = strtoupper(md5(
            $request->input('merchant_id')
            .$request->input('order_id')
            .$request->input('payhere_amount')
            .$request->input('payhere_currency')
            .$request->input('status_code')
            .$this->secretHash()
        ));

        if ($request->input('merchant_id') !== $this->merchantId
            || ! hash_equals($expected, (string) $request->input('md5sig'))) {
            return null;
        }

        return new PaymentResult(
            (string) $request->input('order_id'),
            (string) $request->input('status_code') === '2',
            (string) $request->input('payment_id'),
            (int) round((float) $request->input('payhere_amount')),
            $request->all(),
        );
    }
}
