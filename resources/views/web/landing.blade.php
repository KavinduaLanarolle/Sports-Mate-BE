@extends('layouts.app')
@section('title', 'Every court in Sri Lanka')
@section('content')
@include('partials.leaflet')

<section class="hero">
    <div class="wrap">
        <p class="eyebrow">Sports Mate</p>
        <h1>Every court.<br><span class="muted">Three taps.</span></h1>
        <p class="lede">Badminton, futsal, cricket nets, tennis and more, all across Sri Lanka. See what's open, pick a time, and play.</p>
        <form class="hero-search" method="get" action="{{ route('book') }}" role="search">
            <label class="sr" for="hq">Search venues or areas</label>
            <input class="sm-input" id="hq" name="q" placeholder="Try Nugegoda, Kandy or a venue">
            <button class="sm-btn sm-btn-primary" type="submit">Find a court</button>
        </form>
        <div class="hero-actions">
            <a class="link-more" href="{{ route('map') }}">See every court on the map</a>
        </div>
    </div>
</section>

<section class="band tight">
    <div class="wrap">
        <div class="stats-strip reveal">
            <div><b>{{ number_format($courtCount) }}</b><span>courts on the map</span></div>
            <div><b>{{ $partnerCount }}</b><span>book instantly</span></div>
            <div><b>{{ max($areas, 1) }}</b><span>towns and areas</span></div>
        </div>
    </div>
</section>

<section class="band soft" id="how">
    <div class="wrap center">
        <p class="eyebrow reveal">How it works</p>
        <h2 class="reveal d1">Find. Pick.<br><span class="muted">Play.</span></h2>
        <p class="lede reveal d2">No calls, no waiting for a reply. Real open times, a clear price and free cancellation up to the venue's cut-off.</p>
        <div class="taps">
            <div class="tap reveal"><span class="n">01</span><h3>Find</h3><p>Courts near you with open times today, sorted by what's free.</p></div>
            <div class="tap reveal d1"><span class="n">02</span><h3>Pick</h3><p>Tap an hour, tap the next one to play longer. Any free court is fine too.</p></div>
            <div class="tap reveal d2"><span class="n">03</span><h3>Play</h3><p>Pay by card, get your ticket, show up. Make it weekly with one switch.</p></div>
        </div>
    </div>
</section>

<section class="band" id="map">
    <div class="wrap center">
        <p class="eyebrow reveal">The court map</p>
        <h2 class="reveal d1">Every court in Sri Lanka.<br><span class="muted">On one map.</span></h2>
        <p class="lede reveal d2">Red pins book instantly. The rest are every other court we know of, with a number to call.</p>
        <div class="map-card zoom">
            <div class="map" id="preview-map" aria-label="Map of sports courts in Sri Lanka"></div>
            <a class="sm-btn sm-btn-primary map-cta" href="{{ route('map') }}">Open the map</a>
        </div>
    </div>
</section>

@if ($featured->isNotEmpty())
<section class="band soft">
    <div class="wrap">
        <div class="center">
            <p class="eyebrow reveal">Book tonight</p>
            <h2 class="reveal d1">Ready when<br><span class="muted">you are.</span></h2>
        </div>
        <div class="venues" style="margin-top:56px">
            @foreach ($featured as $i => $v)
                @php($courts = $v->courts->where('is_active', true))
                <a class="sm-venue venue-link reveal d{{ $i + 1 }}" href="{{ route('venue', $v) }}">
                    <div class="sm-venue-art {{ $v->photo_url ? 'photo' : '' }}" @if($v->photo_url) style="background-image:url('{{ $v->photo_url }}')" @endif></div>
                    <div class="sm-venue-body">
                        <div class="sm-venue-top">
                            <div><h3>{{ $v->name }}</h3><div class="sm-meta">{{ $v->area }} · {{ $courts->pluck('sport.name')->filter()->unique()->implode(', ') }}</div></div>
                            @if ($courts->min('price_per_hour'))<div class="sm-price">{{ lkr($courts->min('price_per_hour')) }}<small>per hour</small></div>@endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <p class="center" style="margin-top:40px"><a class="link-more" href="{{ route('book') }}">See all open times</a></p>
    </div>
</section>
@endif

<section class="band" id="owners">
    <div class="wrap split">
        <div>
            <p class="eyebrow reveal">For court owners</p>
            <h2 class="reveal d1">Your court is<br><span class="muted">already on the map.</span></h2>
            <p class="lede reveal d2">Players are finding it right now. Claim it for free and take bookings and payments online. No more phone tag.</p>
            <ul class="ticks reveal d2">
                <li>Free to join. You set the hours, prices and cancel rules.</li>
                <li>Paid bookings land in your schedule. You approve or they confirm instantly.</li>
                <li>Close slots for coaching or events in a tap.</li>
            </ul>
            <div class="hero-actions" style="justify-content:flex-start;gap:24px">
                <a class="sm-btn sm-btn-primary" href="{{ route('owners') }}">List your court</a>
                <a class="link-more" href="{{ route('map') }}">Find yours on the map</a>
            </div>
        </div>
        <div class="reveal d2" aria-hidden="true">
            <div class="sm-ticket" style="margin:0 auto;width:100%">
                <div class="sm-ticket-head"><div class="sm-ticket-time">6–8 PM</div><div class="sm-ticket-date">Friday · Court 2 · Badminton</div></div>
                <div class="sm-ticket-body">
                    <div class="sm-kv"><span>Player</span><b>Booked and paid</b></div>
                    <div class="sm-kv"><span>Payout</span><b>LKR 4,800</b></div>
                    <div class="sm-kv"><span>Repeats</span><b>Every Friday</b></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="band soft center">
    <div class="wrap">
        <h2 class="reveal">Friday night.<br><span class="muted">Sorted.</span></h2>
        <div class="hero-actions reveal d1"><a class="sm-btn sm-btn-primary" href="{{ route('book') }}">Book a court</a></div>
    </div>
</section>

@push('scripts')
<script>
(() => {
    const el = document.getElementById('preview-map');
    let done = false;
    const load = () => {
        if (done) return; done = true;
        fetch('{{ url('/api/v1/map') }}', { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(j => SportsMateMap(el, { pins: j.data, tiles: @json(config('services.map.tiles')), attribution: @json(config('services.map.attribution')), preview: true, fit: j.data.length > 0 }))
            .catch(() => {});
    };
    if ('IntersectionObserver' in window) {
        new IntersectionObserver((es, io) => { if (es.some(e => e.isIntersecting)) { load(); io.disconnect(); } }, { rootMargin: '300px' }).observe(el);
    } else { load(); }
})();
</script>
@endpush
@endsection
