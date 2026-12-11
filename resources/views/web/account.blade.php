@extends('layouts.app')
@section('title', 'Wallet')
@section('content')
<div class="wrap" style="max-width:640px">
    <section class="page-head">
        <h1 class="h1">Sports Mate Wallet</h1>
        <div class="sm-ticket" style="max-width:none"><div class="sm-ticket-head"><div class="sm-ticket-date">Balance</div><div class="sm-ticket-time">{{ lkr($user->wallet_balance) }}</div></div></div>
        <p class="lede">Refunds land here instantly and are used first on your next booking.</p>
    </section>
    <section class="section">
        <h2 class="sm-h2">History</h2>
        @forelse ($tx as $t)
            <div class="sm-kv"><span>{{ $t->description }} · {{ $t->created_at->format('j M') }}</span><b style="color: {{ $t->amount > 0 ? 'var(--success)' : 'var(--ink)' }}">{{ $t->amount > 0 ? '+' : '−' }} {{ lkr(abs($t->amount)) }}</b></div>
        @empty
            <p class="sm-meta">Nothing yet.</p>
        @endforelse
    </section>
    <section class="section">
        <h2 class="sm-h2">Profile</h2>
        <form method="post" action="{{ route('account.update') }}" class="sm-col">
            @csrf
            <div class="sm-field"><label for="name">Name</label><input class="sm-input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="sm-field"><label for="email">Email <span class="sm-meta">(for receipts)</span></label><input class="sm-input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}"></div>
            <div class="sm-field"><label>Phone</label><div class="sm-meta">{{ $user->phone }}</div></div>
            <div class="sm-row"><button class="sm-btn" type="submit">Save</button></div>
        </form>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="sm-btn sm-btn-ghost" type="submit">Sign out</button></form>
    </section>
</div>
@endsection
