<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Local/testing gateway. Checkout opens a page in this app with Pay and Fail
 * buttons, which posts a notification signed with the app key.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function checkout(Payment $payment): CheckoutForm
    {
        return new CheckoutForm(route('payments.fake.show', $payment->order_id), [], 'GET');
    }

    public static function sign(string $orderId, string $status): string
    {
        return hash_hmac('sha256', $orderId.'|'.$status, (string) config('app.key'));
    }

    public function verifyNotification(Request $request): ?PaymentResult
    {
        $orderId = (string) $request->input('order_id');
        $status = (string) $request->input('status');
        if (! hash_equals(self::sign($orderId, $status), (string) $request->input('sig'))) {
            return null;
        }

        return new PaymentResult($orderId, $status === 'paid', 'FAKE-'.$orderId, null, $request->all());
    }
}
