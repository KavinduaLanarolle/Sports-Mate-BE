@extends('layouts.app')
@section('title', 'Review & pay')
@section('body_class', 'has-bar')
@section('content')
@php($user = auth()->user())
@php($wallet = $user ? min($user->wallet_balance, $quote['total']) : 0)
@php($due = $quote['total'] - $wallet)
@php($startsAt = $date->copy()->setTime((int) $data['start'], 0))
<div class="wrap">
    @include('partials.steps', ['step' => 3])
    <div class="two" style="padding-top: var(--space-4)">
        <section class="sm-col">
            <a class="sm-back" href="{{ route('venue', ['venue' => $venue, 'sport' => $sport->slug, 'date' => $date->toDateString(), 'start' => $data['start']]) }}">
                <svg class="sm-ico" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg> Change time</a>
            <h1 class="sm-h">Review &amp; pay</h1>
            <div class="sm-ticket" style="max-width:none">
                <div class="sm-ticket-head">
                    <div class="sm-ticket-time">{{ $startsAt->format('g:i') }}<span style="font-size:28px"> {{ $startsAt->format('A') }}</span></div>
                    <div class="sm-ticket-date">{{ $date->format('l j F') }} · {{ (int) $data['end'] - (int) $data['start'] }} hr{{ (int) $data['end'] - (int) $data['start'] > 1 ? 's' : '' }}</div>
                </div>
                <div class="sm-ticket-body">
                    <div class="sm-kv"><span>Venue</span><b>{{ $venue->name }}</b></div>
                    <div class="sm-kv"><span>Court</span><b>{{ $quote['court']->name }} · {{ $quote['court']->indoor ? 'Indoor' : 'Outdoor' }}</b></div>
                    <div class="sm-kv"><span>Sport</span><b>{{ $sport->name }}</b></div>
                    <div class="sm-kv"><span>Time</span><b>{{ format_hour((int) $data['start']) }} – {{ format_hour((int) $data['end']) }}</b></div>
                    <div class="sm-kv"><span>Cancel</span><b>Free until {{ $startsAt->copy()->subHours($venue->free_cancel_hours)->format('D g:i A') }}</b></div>
                </div>
            </div>
        </section>

        <section class="sm-col">
            <form method="get" action="{{ route('checkout') }}" class="sm-card">
                @foreach (['venue', 'sport', 'date', 'start', 'end', 'court'] as $k)
                    @if (isset($data[$k]))<input type="hidden" name="{{ $k }}" value="{{ $data[$k] }}">@endif
                @endforeach
                <input type="hidden" name="repeat" value="0">
                <label class="sm-toggle switch-row">
                    <span><b>Repeat weekly</b><br><span class="sm-meta">Same time for {{ config('sportsmate.repeat_weeks') }} weeks, paid now</span></span>
                    <input type="checkbox" name="repeat" value="1" @checked($data['repeat'] ?? false) onchange="this.form.submit()">
                    <span class="sm-switch" aria-hidden="true"></span>
                </label>
                @if (($data['repeat'] ?? false) && count($quote['skipped']))
                    <p class="sm-help">Not free on {{ collect($quote['skipped'])->map->format('j M')->join(', ') }}, so those weeks are left out.</p>
                @endif
            </form>

            <div class="sm-card">
                <div class="sm-kv"><span>{{ count($quote['dates']) > 1 ? count($quote['dates']).' games × '.lkr($quote['per_game']) : 'Court fee' }}</span><b>{{ lkr($quote['total']) }}</b></div>
                @if ($wallet > 0)
                    <div class="sm-kv"><span>Sports Mate Wallet</span><b>− {{ lkr($wallet) }}</b></div>
                @endif
                <div class="sm-kv" style="font-size:18px"><span>To pay</span><b class="sm-price">{{ lkr($due) }}</b></div>
            </div>

            @guest
                <form method="post" action="{{ route('signin.code') }}" class="sm-card" id="email-form">
                    @csrf
                    <input type="hidden" name="next" value="{{ request()->fullUrl() }}">
                    <div class="sm-field">
                        <label for="email">Your email</label>
                        <input class="sm-input" id="email" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@gmail.com" value="{{ old('email') }}" required>
                        <span class="sm-help">We'll email you a code. No password needed.</span>
                        @error('email')<span class="err" role="alert">{{ $message }}</span>@enderror
                    </div>
                </form>
            @endguest
            @error('start')<p class="err" role="alert">{{ $message }}</p>@enderror
        </section>
    </div>
</div>

<form class="bar-fixed" method="post" action="{{ route('book.place') }}">
    @csrf
    @foreach (['venue', 'sport', 'date', 'start', 'end', 'court', 'repeat'] as $k)
        @if (isset($data[$k]))<input type="hidden" name="{{ $k }}" value="{{ $data[$k] }}">@endif
    @endforeach
    <input type="hidden" name="use_wallet" value="1">
    <div class="sm-bar">
        <div class="sm-bar-sum"><b>{{ lkr($due) }}</b><span>{{ $date->format('D j M') }} · {{ format_hour((int) $data['start']) }} – {{ format_hour((int) $data['end']) }}</span></div>
        @auth
            <button class="sm-btn sm-btn-primary" type="submit">{{ $due > 0 ? 'Pay' : 'Book now' }}</button>
        @else
            <button class="sm-btn sm-btn-primary" type="submit" form="email-form">Send code</button>
        @endauth
    </div>
</form>
@endsection
