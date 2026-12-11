<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Test payment · Sports Mate</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/components.css') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
<div class="fake-pay sm-pad">
    <img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate" style="height:34px">
    <span class="sm-badge sm-badge-wait">Test payment · no money moves</span>
    <h1 class="sm-h">Pay {{ lkr($payment->amount) }}</h1>
    <p class="sm-meta">Order {{ $payment->order_id }}. This page stands in for the real payment provider until one is connected.</p>
    <form method="post" action="{{ route('payments.fake.complete') }}">@csrf
        <input type="hidden" name="order_id" value="{{ $payment->order_id }}"><input type="hidden" name="status" value="paid"><input type="hidden" name="sig" value="{{ $paid }}">
        <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">Pay</button>
    </form>
    <form method="post" action="{{ route('payments.fake.complete') }}">@csrf
        <input type="hidden" name="order_id" value="{{ $payment->order_id }}"><input type="hidden" name="status" value="failed"><input type="hidden" name="sig" value="{{ $failed }}">
        <button class="sm-btn sm-btn-block" type="submit">Simulate a failed payment</button>
    </form>
</div>
</body></html>
