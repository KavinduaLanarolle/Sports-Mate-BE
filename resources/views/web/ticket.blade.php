@extends('layouts.app')
@section('title', $b->reference)
@section('content')
@php($v = $b->court->venue)
<div class="wrap">
    <div class="ticket-wrap">
        @if ($b->displayState() === 'confirmed' && $b->confirmed_at && $b->confirmed_at->gt(now()->subMinutes(5)))
            <div class="sm-done"><img class="sm-done-mark" src="{{ asset('brand/mark-slot-ball.svg') }}" alt=""><h1 class="sm-h">You're booked</h1></div>
        @elseif ($b->displayState() === 'waiting')
            <div class="sm-done"><h1 class="sm-h">Sent to the venue</h1><p class="lede">{{ $v->name }} usually replies within {{ $v->approval_reply_minutes }} minutes. Your slot is held until then.</p></div>
        @endif
        <div class="sm-ticket">
            <div class="sm-ticket-head">
                <div class="sm-ticket-time">{{ $b->startsAt()->format('g:i') }}<span style="font-size:28px"> {{ $b->startsAt()->format('A') }}</span></div>
                <div class="sm-ticket-date">{{ $b->date->format('l j F') }} · {{ $b->hours() }} hr{{ $b->hours() > 1 ? 's' : '' }}</div>
            </div>
            <div class="sm-ticket-body">
                <div class="sm-row" style="gap:6px">@include('partials.badge', ['b' => $b])</div>
                <div class="sm-kv"><span>Venue</span><b>{{ $v->name }}</b></div>
                <div class="sm-kv"><span>Court</span><b>{{ $b->court->name }} · {{ $b->court->sport->name }}</b></div>
                <div class="sm-kv"><span>Time</span><b>{{ $b->timeLabel() }}</b></div>
                <div class="sm-kv"><span>Paid</span><b>{{ lkr($b->amount) }}</b></div>
                <div class="sm-kv"><span>Booking</span><b>{{ $b->reference }}</b></div>
                @if ($b->status === 'cancelled')
                    <div class="sm-kv"><span>Refund</span><b>{{ lkr((int) $b->refund_amount) }} to wallet</b></div>
                @else
                    <div class="sm-kv"><span>Cancel</span><b>Free until {{ $b->freeCancelUntil()->format('D g:i A') }}</b></div>
                @endif
            </div>
        </div>
        <div class="sm-row" style="justify-content:center">
            @if ($v->lat && $v->lng)
                <a class="sm-btn" href="https://www.google.com/maps/dir/?api=1&destination={{ $v->lat }},{{ $v->lng }}" target="_blank" rel="noopener">Directions</a>
            @endif
            @unless ($appOnly)<a class="sm-btn" href="{{ route('games.index') }}">My games</a>@endunless
        </div>
        @if ($appOnly)
            @include('partials.app-card', ['title' => 'Your ticket lives in the app.', 'text' => 'Get reminders, change or cancel, and book again in two taps. Sign in with '.auth()->user()->email.'.'])
        @elseif ($b->canCancel() && $b->status !== 'pending_payment')
            <form method="post" action="{{ route('games.cancel', $b) }}" class="sm-card" style="max-width:360px;width:100%"
                  onsubmit="return confirm('Cancel this game? {{ lkr($b->refundIfCancelledNow()) }} goes back to your wallet.')">
                @csrf
                <div class="sm-kv"><span>Refund if you cancel now</span><b>{{ lkr($b->refundIfCancelledNow()) }}</b></div>
                <button class="sm-btn sm-btn-block" type="submit">Cancel game</button>
            </form>
        @endif
        @error('booking')<p class="err" role="alert">{{ $message }}</p>@enderror
    </div>
</div>
@endsection
