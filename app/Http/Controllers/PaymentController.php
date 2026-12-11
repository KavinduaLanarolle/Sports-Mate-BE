<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;

/**
 * Hosted checkout, shared by the web app and the mobile apps (which open
 * checkout_url in the browser and then poll the booking).
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGateway $gateway, private readonly BookingService $bookings) {}

    private function open(string $orderId): Payment
    {
        $payment = Payment::where('order_id', $orderId)->with('booking')->firstOrFail();
        abort_if($payment->status === 'paid', 410, 'Already paid.');
        abort_if($payment->booking->status !== Booking::PENDING_PAYMENT || $payment->booking->hold_expires_at?->isPast(), 410, 'This hold has expired. Please book again.');

        return $payment;
    }

    public function start(string $orderId)
    {
        $payment = $this->open($orderId);
        $form = $this->gateway->checkout($payment);

        if ($form->method === 'GET') {
            return redirect()->away($form->action);
        }

        return view('payments.redirect', ['form' => $form, 'payment' => $payment]);
    }

    public function return(Request $request, string $orderId)
    {
        $payment = Payment::where('order_id', $orderId)->with('booking')->firstOrFail();

        return $request->user()?->id === $payment->booking->user_id
            ? redirect()->route('games.show', $payment->booking)
            : view('payments.done', ['payment' => $payment->fresh('booking')]);
    }

    public function notify(Request $request, string $provider)
    {
        abort_unless($provider === $this->gateway->name(), 404);
        $result = $this->gateway->verifyNotification($request);
        abort_unless($result, 400, 'Bad signature');
        $this->bookings->handlePaymentResult($result);

        return response('OK');
    }

    // ---- Fake gateway (local / testing only) ----

    public function fakeShow(string $orderId)
    {
        abort_unless($this->gateway instanceof FakeGateway, 404);
        $payment = $this->open($orderId);

        return view('payments.fake', [
            'payment' => $payment,
            'paid' => FakeGateway::sign($orderId, 'paid'),
            'failed' => FakeGateway::sign($orderId, 'failed'),
        ]);
    }

    public function fakeComplete(Request $request)
    {
        abort_unless($this->gateway instanceof FakeGateway, 404);
        $result = $this->gateway->verifyNotification($request);
        abort_unless($result, 400);
        $this->bookings->handlePaymentResult($result);

        return redirect()->route('payments.return', $result->orderId);
    }
}
