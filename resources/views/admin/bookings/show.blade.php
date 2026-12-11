@extends('admin.layout')
@section('title', $b->reference)
@section('content')
<div class="head"><h1 class="h1">{{ $b->reference }}</h1><div>@include('admin.partials.badge', ['b' => $b])</div></div>
<div class="grid2" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr))">
    <section class="panel"><h2>Game</h2><div class="body" style="gap:var(--space-2)">
        <div class="sm-kv"><span>When</span><b>{{ $b->date->format('l j F') }} · {{ $b->timeLabel() }}</b></div>
        <div class="sm-kv"><span>Venue</span><b>{{ $b->court->venue->name }}</b></div>
        <div class="sm-kv"><span>Court</span><b>{{ $b->court->name }} · {{ $b->court->sport->name }}</b></div>
        <div class="sm-kv"><span>Amount</span><b>{{ lkr($b->amount) }}</b></div>
        <div class="sm-kv"><span>Wallet used</span><b>{{ lkr($b->wallet_used) }}</b></div>
        @if ($b->repeats_weekly)<div class="sm-kv"><span>Series</span><b>Weekly · <a href="{{ route('admin.bookings.index', ['q' => '']) }}">#{{ $b->series_id }}</a></b></div>@endif
        @if ($b->status === 'cancelled')
            <div class="sm-kv"><span>Cancelled by</span><b>{{ ucfirst($b->cancelled_by) }} · {{ $b->cancelled_at?->format('j M g:i A') }}</b></div>
            <div class="sm-kv"><span>Refund</span><b>{{ lkr((int) $b->refund_amount) }}</b></div>
            @if ($b->cancel_reason)<div class="sm-kv"><span>Reason</span><b>{{ $b->cancel_reason }}</b></div>@endif
        @endif
    </div></section>
    <section class="panel"><h2>Player</h2><div class="body" style="gap:var(--space-2)">
        <div class="sm-kv"><span>Name</span><b>{{ $b->user->name ?: '—' }}</b></div>
        <div class="sm-kv"><span>Phone</span><b><a href="tel:{{ $b->user->phone }}">{{ $b->user->phone }}</a></b></div>
        <div class="sm-kv"><span>Email</span><b>{{ $b->user->email ?: '—' }}</b></div>
        <div class="sm-kv"><span>Wallet</span><b>{{ lkr($b->user->wallet_balance) }}</b></div>
    </div></section>
    <section class="panel"><h2>Payments</h2><div class="body" style="gap:var(--space-2)">
        @forelse ($b->payments as $p)
            <div class="sm-kv"><span>{{ strtoupper($p->provider) }} · {{ $p->order_id }}</span><b>{{ lkr($p->amount) }} · {{ $p->status }}</b></div>
        @empty
            <p class="sm-meta">Paid from wallet{{ $b->series_id && $b->series_id !== $b->id ? ' or with the first game of the series' : '' }}.</p>
        @endforelse
    </div></section>
</div>
<div class="sm-row">
    @if ($b->status === 'pending_venue')
        <form method="post" action="{{ route('admin.bookings.approve', $b) }}">@csrf<button class="sm-btn sm-btn-primary" type="submit">Confirm booking</button></form>
    @endif
    @if (in_array($b->status, ['pending_venue', 'confirmed', 'pending_payment']) && ! $b->isPast())
        <form method="post" action="{{ route('admin.bookings.cancel', $b) }}" class="sm-row" onsubmit="return confirm('Cancel and refund {{ lkr($b->amount) }} to the player\'s wallet?')">
            @csrf
            <input class="sm-input" name="reason" placeholder="Reason (shown to player)">
            <button class="sm-btn" type="submit">Cancel &amp; refund</button>
        </form>
    @endif
</div>
@endsection
