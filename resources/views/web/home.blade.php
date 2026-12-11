@extends('layouts.app')
@section('title', 'Book a court')
@section('content')
@php($link = fn (array $p) => route('home', array_merge(['sport' => $sport?->slug, 'date' => $date->toDateString(), 'q' => $q ?: null], $p)))
<div class="wrap">
    <section class="page-head stripes">
        <h1 class="h1">Book a court</h1>
        <p class="lede">Courts near you with open times {{ $date->isToday() ? 'today' : 'on '.$date->format('D j M') }}. Tap a time to book.</p>
        <form method="get" action="{{ route('home') }}" role="search" class="sm-row">
            <input type="hidden" name="sport" value="{{ $sport?->slug }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <label class="sr" for="q">Search venues or areas</label>
            <input class="sm-input" id="q" name="q" value="{{ $q }}" placeholder="Venue or area" style="flex:1;max-width:360px">
            <button class="sm-btn" type="submit">Search</button>
        </form>
    </section>

    <section class="filters" aria-label="Filters">
        <div class="chips" role="group" aria-label="Sport">
            @foreach ($sports as $s)
                <a class="sm-chip" href="{{ $link(['sport' => $s->slug]) }}" aria-pressed="{{ $sport?->id === $s->id ? 'true' : 'false' }}">{{ $s->name }}</a>
            @endforeach
        </div>
        @include('partials.dates', ['link' => fn ($d) => $link(['date' => $d])])
    </section>

    <section class="section" aria-label="Venues">
        <h2 class="sm-h2">{{ $venues->count() }} {{ Str::plural('venue', $venues->count()) }} · {{ $sport?->name }}</h2>
        @if ($venues->isEmpty())
            <div class="empty">No venues match. Try another sport or clear the search.</div>
        @endif
        <div class="venues">
            @foreach ($venues as $row)
                @php($v = $row['venue'])
                @php($vurl = fn ($extra = []) => route('venue', array_merge(['venue' => $v, 'sport' => $sport?->slug, 'date' => $date->toDateString()], $extra)))
                <article class="sm-venue">
                    <a class="venue-link" href="{{ $vurl() }}">
                        <div class="sm-venue-art {{ $v->photo_url ? 'photo' : '' }}" @if($v->photo_url) style="background-image:url('{{ $v->photo_url }}')" @endif></div>
                    </a>
                    <div class="sm-venue-body">
                        <div class="sm-venue-top">
                            <div>
                                <h3><a class="venue-link" href="{{ $vurl() }}">{{ $v->name }}</a></h3>
                                <div class="sm-meta">{{ $v->area }} · Free cancel {{ $v->free_cancel_hours }} hrs before</div>
                            </div>
                            @if ($row['price_from'])
                                <div class="sm-price">{{ lkr($row['price_from']) }}<small>per hour</small></div>
                            @endif
                        </div>
                        @if (count($row['next']))
                            <div class="sm-next" aria-label="Next open times">
                                @foreach ($row['next'] as $s)
                                    <a class="sm-slot" href="{{ $vurl(['start' => $s['hour']]) }}">{{ $s['label'] }}@if($s['state'] === 'last')<small>1 court left</small>@endif</a>
                                @endforeach
                            </div>
                        @else
                            <div class="sm-meta">Fully booked {{ $date->isToday() ? 'today' : 'this day' }}. <a href="{{ $link(['date' => $date->copy()->addDay()->toDateString()]) }}">Try {{ $date->copy()->addDay()->format('D') }}</a></div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
