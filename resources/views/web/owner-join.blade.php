@extends('layouts.app')
@section('title', 'Put your court on Sports Mate')
@section('content')
<div class="wrap join">
    <section class="page-head">
        <p class="eyebrow">Free for {{ $trialDays }} days</p>
        <h1 class="h1">Put your court on Sports Mate</h1>
        <p class="lede">Five minutes and you're live. You can change prices and hours later.</p>
    </section>
    <form method="post" action="{{ route('owner.store') }}" class="sm-col" style="gap:28px">
        @csrf
        @if ($listing)
            <input type="hidden" name="listing_id" value="{{ $listing->id }}">
            <div class="claim-note">You're claiming <b>{{ $listing->name }}</b>{{ $listing->area ? ', '.$listing->area : '' }} from the court map.</div>
        @endif

        <div class="sm-card sm-col">
            <h2 class="sm-h2" style="margin:0">Your venue</h2>
            <div class="form-grid">
                <div class="sm-field full"><label for="venue_name">Venue name</label>
                    <input class="sm-input" id="venue_name" name="venue_name" value="{{ old('venue_name', $listing?->name) }}" required maxlength="120" placeholder="Shuttle Arena">
                    @error('venue_name')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field"><label for="area">Town or area</label>
                    <input class="sm-input" id="area" name="area" value="{{ old('area', $listing?->area) }}" required maxlength="80" placeholder="Nugegoda">
                    @error('area')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field"><label for="phone">Venue phone <span class="sm-meta">(optional, shown to players)</span></label>
                    <input class="sm-input" id="phone" name="phone" value="{{ old('phone', $listing?->phone) }}" inputmode="tel" maxlength="20">
                    @error('phone')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field full"><label for="address">Address <span class="sm-meta">(optional)</span></label>
                    <input class="sm-input" id="address" name="address" value="{{ old('address', $listing?->address) }}" maxlength="200"></div>
                <div class="sm-field"><label for="opens_at">Opens</label>
                    <select class="sm-input" id="opens_at" name="opens_at">@for ($h = 0; $h <= 23; $h++)<option value="{{ $h }}" @selected((int) old('opens_at', 6) === $h)>{{ format_hour($h) }}</option>@endfor</select></div>
                <div class="sm-field"><label for="closes_at">Closes</label>
                    <select class="sm-input" id="closes_at" name="closes_at">@for ($h = 1; $h <= 24; $h++)<option value="{{ $h }}" @selected((int) old('closes_at', 22) === $h)>{{ $h === 24 ? 'Midnight' : format_hour($h) }}</option>@endfor</select>
                    @error('closes_at')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field full">
                    <input type="hidden" name="lat" id="lat" value="{{ old('lat') }}"><input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">
                    <button class="sm-btn" type="button" id="locate">Use my location for the map pin</button>
                    <span class="sm-help" id="locate-help">{{ $listing && $listing->lat ? 'We already have this venue on the map.' : 'Tap this while you are at the venue. Optional.' }}</span>
                </div>
            </div>
        </div>

        <div class="sm-card">
            <h2 class="sm-h2" style="margin:0 0 6px">Your courts</h2>
            <p class="sm-meta" style="margin:0 0 16px">Fill in the sports you have. Leave the rest empty.</p>
            <div class="join-head"><span>Sport</span><span>Courts</span><span>LKR per hour</span></div>
            @foreach ($sports as $s)
                <div class="join-sport">
                    <label for="c-{{ $s->id }}">{{ $s->name }}</label>
                    <input class="sm-input" id="c-{{ $s->id }}" name="courts[{{ $s->id }}][count]" type="number" min="0" max="30" inputmode="numeric" value="{{ old("courts.{$s->id}.count") }}" placeholder="0">
                    <input class="sm-input" name="courts[{{ $s->id }}][price]" type="number" min="100" step="50" inputmode="numeric" value="{{ old("courts.{$s->id}.price") }}" placeholder="2,000" aria-label="{{ $s->name }} price per hour">
                </div>
            @endforeach
            @error('courts')<p class="err" role="alert">{{ $message }}</p>@enderror
            @error('courts.*')<p class="err" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="sm-col" style="gap:10px">
            <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">Go live, free for {{ $trialDays }} days</button>
            <p class="sm-help" style="margin:0;text-align:center">After the trial it's {{ lkr(config('sportsmate.owners.monthly_fee')) }} a month by bank transfer. No card needed. Signed in as {{ auth()->user()->email }}.</p>
        </div>
    </form>
</div>
@push('scripts')
<script>
document.getElementById('locate').addEventListener('click', function () {
    var help = document.getElementById('locate-help');
    if (!navigator.geolocation) { help.textContent = 'Your browser cannot share location. That is fine, we can add the pin later.'; return; }
    help.textContent = 'Finding you…';
    navigator.geolocation.getCurrentPosition(function (p) {
        document.getElementById('lat').value = p.coords.latitude.toFixed(6);
        document.getElementById('lng').value = p.coords.longitude.toFixed(6);
        help.textContent = 'Pin set. Thanks!';
    }, function () { help.textContent = 'Could not get your location. That is fine, we can add the pin later.'; }, { enableHighAccuracy: true, timeout: 10000 });
});
</script>
@endpush
@endsection
