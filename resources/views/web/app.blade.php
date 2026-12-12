@extends('layouts.app')
@section('title', 'Get the app')
@section('content')
<div class="wrap get-app">
    <section class="get-app-hero reveal">
        <img class="app-card-icon lg" src="{{ asset('brand/app-icon.svg') }}" alt="">
        <p class="eyebrow">Sports Mate for Android and iPhone</p>
        <h1 class="display">Your games live<br>in the app.</h1>
        <p class="lede">Tickets, reminders, changes and your wallet, all in one place. Book again in two taps.
            @auth Sign in with <b>{{ auth()->user()->email }}</b> and everything is there. @endauth</p>
        @include('partials.store-buttons')
    </section>

    @if ($upcoming->isNotEmpty())
        <section class="section get-app-games">
            <h2 class="sm-h2">Coming up</h2>
            @foreach ($upcoming as $b)
                <a class="sm-kv" href="{{ route('games.show', $b) }}"><span>{{ $b->court->venue->name }} · {{ $b->date->format('D j M') }}</span><b>{{ $b->timeLabel() }} ›</b></a>
            @endforeach
            <p class="sm-help">You can open a ticket here to show at the venue. Changes and cancelling are in the app.</p>
        </section>
    @endif

    <section class="section get-app-points">
        <div><b>Reminders</b><span>A nudge before every game, so nobody forgets.</span></div>
        <div><b>Change or cancel</b><span>Refunds land in your wallet straight away.</span></div>
        <div><b>Book again</b><span>Same court, same time, two taps.</span></div>
    </section>

    @auth
        <form method="post" action="{{ route('logout') }}" class="get-app-out">@csrf<button class="sm-btn sm-btn-ghost" type="submit">Sign out</button></form>
    @endauth
</div>
@endsection
