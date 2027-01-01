@extends('layouts.app')
@section('title', 'Every court in Sri Lanka')
@section('content')
@include('partials.leaflet')

<section class="hero" data-hero>
    <div class="hero-gear" aria-hidden="true">
        <div class="hg hg-shuttle" data-hero-shuttle>@include('partials.gear.shuttle', ['id' => 'hs'])</div>
        <div class="hg hg-ball" data-speed="-0.25" data-spin="0.15">@include('partials.gear.tennis', ['id' => 'ht'])</div>
        <div class="hg hg-cricket" data-speed="-0.4" data-spin="-0.2">@include('partials.gear.cricket', ['id' => 'hc'])</div>
    </div>
    <div class="wrap hero-copy" data-hero-copy>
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

<section class="rally" id="how" data-rally>
    <div class="rally-stage">
        <div class="rally-copy">
            <p class="eyebrow">How it works</p>
            <div class="rally-steps">
                <div class="rs" data-step="0"><span class="n">01</span><h2>Find.</h2><p>Courts near you with open times today, sorted by what's free.</p></div>
                <div class="rs" data-step="1"><span class="n">02</span><h2>Pick.</h2><p>Tap an hour. Tap the next one to play longer. No calls, no waiting.</p></div>
                <div class="rs" data-step="2"><span class="n">03</span><h2>Play.</h2><p>Pay by card, get your ticket, walk on court. Free cancel up to the venue's cut-off.</p></div>
            </div>
        </div>
        <div class="court" aria-hidden="true">
            <svg class="court-svg" viewBox="0 0 800 460" preserveAspectRatio="xMidYMid meet">
                <defs>
                    <linearGradient id="floor" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0E0E10"/><stop offset="1" stop-color="#1A1A1D"/></linearGradient>
                    <pattern id="mesh" width="8" height="8" patternUnits="userSpaceOnUse"><path d="M0 0L8 8M8 0L0 8" stroke="#F5F5F7" stroke-opacity=".22" stroke-width=".7"/></pattern>
                </defs>
                <polygon points="170,180 630,180 780,440 20,440" fill="url(#floor)" stroke="#3A3A3C" stroke-width="2"/>
                <g stroke="#F5F5F7" stroke-opacity=".38" stroke-width="2" fill="none">
                    <polygon points="190,190 610,190 745,425 55,425"/>
                    <line x1="400" y1="190" x2="400" y2="425"/>
                    <line x1="150" y1="260" x2="650" y2="260"/>
                    <line x1="98" y1="350" x2="702" y2="350"/>
                </g>
                <g class="net">
                    <line x1="110" y1="300" x2="110" y2="200" stroke="#8E8E93" stroke-width="4"/>
                    <line x1="690" y1="300" x2="690" y2="200" stroke="#8E8E93" stroke-width="4"/>
                    <rect x="110" y="206" width="580" height="54" fill="url(#mesh)"/>
                    <rect x="110" y="200" width="580" height="7" rx="2" fill="#F5F5F7"/>
                </g>
                <ellipse class="land-ring" cx="560" cy="392" rx="40" ry="10" fill="none" stroke="#E5233A" stroke-width="3"/>
                <ellipse class="shadow" cx="0" cy="0" rx="18" ry="5" fill="#000" opacity=".5"/>
            </svg>
            <div class="rally-shuttle" data-rally-shuttle>@include('partials.gear.shuttle', ['id' => 'rs'])</div>
        </div>
    </div>
</section>

<section class="band try" id="try">
    <div class="wrap split">
        <div class="try-copy reveal">
            <p class="eyebrow">Try the app</p>
            <h2>Tap through it.<br><span class="muted">Right here.</span></h2>
            <p class="lede">This is the real Sports Mate app, running live in your browser. Pick a court, choose a time and try booking. Nothing to install.</p>
            <div class="sm-row try-actions">
                <a class="sm-btn sm-btn-primary" href="/demo/index.html" target="_blank" rel="noopener" data-demo-open>Open the app full screen</a>
            </div>
            <p class="sm-help">Test mode: your sign-in code shows on screen and payments are pretend.</p>
        </div>
        <div class="phone reveal" aria-label="Live Sports Mate app">
            <div class="phone-screen">
                <iframe title="Sports Mate app" data-demo-src="/demo/index.html" loading="lazy" allow="geolocation; clipboard-write"></iframe>
                <button class="phone-start" type="button" data-demo-start>
                    <img src="{{ asset('brand/app-icon.svg') }}" alt="">
                    <b>Tap to start the app</b>
                    <span>Loads in a few seconds</span>
                </button>
            </div>
        </div>
    </div>
</section>

<section class="band words-band" data-words>
    <div class="wrap">
        <p class="words" data-words-text>Badminton. Futsal. Cricket nets. Tennis. Basketball. Every court we know of, in every town, on one map.</p>
        <div class="gear-row" aria-hidden="true">
            <div class="gr" data-speed="0.18" data-spin="0.25">@include('partials.gear.football', ['id' => 'g1'])</div>
            <div class="gr" data-speed="-0.12" data-spin="-0.3">@include('partials.gear.basketball', ['id' => 'g2'])</div>
            <div class="gr" data-speed="0.28" data-spin="0.2">@include('partials.gear.tennis', ['id' => 'g3'])</div>
            <div class="gr" data-speed="-0.2" data-spin="-0.18">@include('partials.gear.cricket', ['id' => 'g4'])</div>
            <div class="gr gr-sh" data-speed="0.1" data-spin="0.1">@include('partials.gear.shuttle', ['id' => 'g5'])</div>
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
<script src="{{ asset('js/scenes.js') }}"></script>
<script>
(function () {
    var frame = document.querySelector('[data-demo-src]'), start = document.querySelector('[data-demo-start]');
    if (!frame) return;
    var small = window.matchMedia('(max-width: 899px)');
    function load() { if (!frame.src) frame.src = frame.dataset.demoSrc; start.classList.add('is-loading'); start.querySelector('b').textContent = 'Starting…'; }
    frame.addEventListener('load', function () { if (frame.src) setTimeout(function () { start.hidden = true; }, 400); });
    start.addEventListener('click', function () {
        // On phones the app is best full screen; on bigger screens it runs inside the frame.
        if (small.matches) { window.location.href = frame.dataset.demoSrc; return; }
        load();
    });
    if ('IntersectionObserver' in window && !small.matches) {
        new IntersectionObserver(function (e, o) { if (e[0].isIntersecting) { load(); o.disconnect(); } }, { rootMargin: '200px' }).observe(frame);
    }
})();
</script>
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
