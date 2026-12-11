<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Opening payment · Sports Mate</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/components.css') }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body onload="document.forms[0].submit()">
<form class="fake-pay sm-pad" method="post" action="{{ $form->action }}">
    @foreach ($form->fields as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate" style="height:34px">
    <p>Opening secure payment for <b>{{ lkr($payment->amount) }}</b>…</p>
    <button class="sm-btn sm-btn-primary" type="submit">Continue to payment</button>
</form>
</body></html>
