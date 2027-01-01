@extends('layouts.app')
@section('title', 'Every court in Sri Lanka')
@section('description', 'Every sports court in Sri Lanka on one map. Tap a district, pick an area like Nugegoda, and book a court in three taps.')
@section('body_class', 'home-isle')
@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush
@section('content')
<section class="isle" data-isle data-tiles="{{ config('services.map.tiles') }}">
    <div class="isle-stage">
        <svg class="isle-map" data-map role="group" aria-label="Map of Sri Lanka by district" viewBox="0 0 450 793" preserveAspectRatio="xMidYMid meet">
            <defs>
                <radialGradient id="isle-glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#E5233A" stop-opacity=".22"/><stop offset="1" stop-color="#E5233A" stop-opacity="0"/></radialGradient>
            </defs>
            <ellipse class="isle-halo" cx="225" cy="420" rx="260" ry="380" fill="url(#isle-glow)"/>
            <g data-districts></g>
            <g data-dots></g>
            <g data-labels></g>
        </svg>
        <button class="isle-back" type="button" data-back hidden aria-label="Zoom out">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg><span>Back</span>
        </button>
        <div class="isle-tip" data-tip hidden></div>
        <div class="isle-legend" aria-hidden="true"><span><i class="dot p"></i>Book online</span><span><i class="dot l"></i>On the map</span></div>
        <div class="isle-streets" data-streets aria-label="Street map of the area"></div>
        <button class="isle-locate" type="button" data-locate hidden><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7.5"/></svg><span>My location</span></button>
        <article class="isle-card" data-card hidden aria-live="polite"></article>
    </div>
    <section class="wk" data-week hidden aria-modal="true" role="dialog" aria-label="Open times this week"></section>

    <aside class="isle-side">
        <nav class="isle-crumbs" data-crumbs aria-label="Where you are"></nav>
        <h1 class="isle-title" data-title>Every court in Sri Lanka.</h1>
        <p class="isle-sub" data-sub>Tap a district to zoom in, then pick an area to see its courts.</p>
        <div class="isle-chips" data-chips role="toolbar" aria-label="Filter by sport">
            <button type="button" class="chip" aria-pressed="true" data-sport="">All sports</button>
            @foreach (['badminton', 'football', 'cricket', 'tennis', 'basketball', 'swimming', 'volleyball', 'squash', 'table-tennis'] as $k)
                <button type="button" class="chip" aria-pressed="false" data-sport="{{ $k }}">{{ $sports[$k] }}</button>
            @endforeach
        </div>
        <ol class="isle-list" data-list></ol>
        <div class="isle-actions">
            <a class="sm-btn sm-btn-primary" href="{{ route('book') }}">Book a court</a>
            <a class="sm-btn" href="/demo/index.html">Try the app</a>
        </div>
        <p class="isle-credit">District shapes © svg-maps (CC BY 4.0) · Courts from Sports Mate and © OpenStreetMap contributors</p>
    </aside>
</section>
<script type="application/json" id="isle-pins">@json($pins)</script>
<script type="application/json" id="isle-sports">@json($sports)</script>
@endsection
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
<script src="{{ asset('js/island.js') }}?v=1" defer></script>
@endpush
