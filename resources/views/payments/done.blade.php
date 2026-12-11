<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Payment · Sports Mate</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/components.css') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
<div class="fake-pay sm-pad">
    <img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate" style="height:34px">
    @if ($payment->status === 'paid')
        <h1 class="sm-h">Payment received</h1><p>Booking {{ $payment->booking->reference }}. You can go back to the Sports Mate app now.</p>
    @else
        <h1 class="sm-h">Payment not completed</h1><p>Nothing was charged. Go back to the app to try again.</p>
    @endif
</div>
</body></html>
