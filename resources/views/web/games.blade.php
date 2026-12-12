@extends('layouts.app')
@section('title', 'My games')
@section('content')
<div class="wrap">
    <section class="page-head"><h1 class="h1">My games</h1></section>
    <nav class="tabs" aria-label="Games">
        <a href="{{ route('games.index') }}" @if($tab === 'upcoming') aria-current="page" @endif>Upcoming</a>
        <a href="{{ route('games.index', ['tab' => 'past']) }}" @if($tab === 'past') aria-current="page" @endif>Past</a>
    </nav>
    <section class="section">
        @forelse ($games as $b)
            <a class="game" href="{{ route('games.show', $b) }}">
                <div class="when"><small>{{ $b->date->format('D') }}</small><b>{{ $b->date->format('j') }}</b><small>{{ $b->date->format('M') }}</small></div>
                <div class="sm-col" style="gap:4px">
                    <h3>{{ $b->court->venue->name }}</h3>
                    <div class="sm-meta">{{ $b->timeLabel() }} · {{ $b->court->name }} · {{ $b->court->sport->name }}</div>
                    <div class="sm-row" style="gap:6px">@include('partials.badge', ['b' => $b])</div>
                </div>
                <div class="sm-price">{{ lkr($b->amount) }}</div>
            </a>
        @empty
            <div class="empty">
                {{ $tab === 'past' ? 'No past games yet.' : 'No games booked.' }}
                <p><a class="sm-btn sm-btn-primary" href="{{ route('book') }}">Book a court</a></p>
            </div>
        @endforelse
    </section>
</div>
@endsection
