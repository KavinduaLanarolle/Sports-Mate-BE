@extends('layouts.app')
@section('title', 'Court map')
@section('description', 'Every sports court in Sri Lanka on one map: badminton, futsal, cricket nets, tennis, basketball and more.')
@section('body_class', 'no-foot')
@section('content')
@include('partials.leaflet')
@php($link = fn (array $p) => route('map', array_filter(array_merge(['sport' => $sport, 'q' => $q], $p))))
<div class="wrap map-page">
    <div class="map-bar">
        <form class="row" method="get" action="{{ route('map') }}" role="search">
            @if ($sport)<input type="hidden" name="sport" value="{{ $sport }}">@endif
            <label class="sr" for="mq">Search courts or areas</label>
            <input class="sm-input" id="mq" name="q" value="{{ $q }}" placeholder="Search courts or areas">
            <button class="sm-btn" type="submit">Search</button>
            <button class="sm-btn sm-btn-ghost" type="button" id="near">Near me</button>
        </form>
        <div class="chips" role="group" aria-label="Sport">
            <a class="sm-chip" href="{{ $link(['sport' => null]) }}" aria-pressed="{{ $sport ? 'false' : 'true' }}">All sports</a>
            @foreach ($sports as $key => $name)
                <a class="sm-chip" href="{{ $link(['sport' => $key]) }}" aria-pressed="{{ $sport === $key ? 'true' : 'false' }}">{{ $name }}</a>
            @endforeach
        </div>
        <div class="legend"><span><i class="p"></i>Book on Sports Mate</span><span><i class="l"></i>Other courts</span><span>{{ $pins->count() }} {{ Str::plural('court', $pins->count()) }}</span><a href="{{ route('owners') }}">Missing a court? Add it</a></div>
    </div>
    <div class="map-body">
        <div class="map-list" aria-label="Courts">
            @forelse ($pins->sortBy(fn ($p) => [$p['kind'] === 'partner' ? 0 : 1, $p['name']])->take(200) as $p)
                <button class="item" type="button" data-id="{{ $p['id'] }}">
                    @if ($p['kind'] === 'partner')<span class="sm-badge sm-badge-red sm-badge-plain" style="justify-self:start">Book now</span>@endif
                    <b>{{ $p['name'] }}</b>
                    <span class="sm-meta">{{ collect([$p['area'], collect($p['sports'])->map(fn ($s) => $sports[$s] ?? $s)->implode(', ')])->filter()->implode(' · ') }}</span>
                </button>
            @empty
                <div class="empty">No courts match. Try another sport or clear the search.</div>
            @endforelse
        </div>
        <div class="map-full"><div class="map" id="court-map" aria-label="Map of courts"></div></div>
    </div>
</div>
@push('scripts')
<script>
(() => {
    const m = SportsMateMap(document.getElementById('court-map'), {
        pins: @json($pins), sports: @json($sports),
        tiles: @json(config('services.map.tiles')), attribution: @json(config('services.map.attribution')),
        fit: {{ ($sport || $q) ? 'true' : 'false' }},
    });
    document.querySelectorAll('.map-list .item').forEach(b => b.addEventListener('click', () => m.open(b.dataset.id)));
    document.getElementById('near').addEventListener('click', () => m.locate());
})();
</script>
@endpush
@endsection
