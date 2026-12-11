@extends('layouts.app')
@section('title', 'For court owners')
@section('description', 'List your sports court on Sports Mate for free and take bookings online.')
@section('content')
<section class="hero" style="padding-bottom:0">
    <div class="wrap">
        <p class="eyebrow">For court owners</p>
        <h1 style="font-size:clamp(56px,10vw,128px)">Fill every<br><span class="red">empty hour.</span></h1>
        <p class="lede">Players across Sri Lanka already find courts on our map. Join for free and they can book and pay for yours in three taps.</p>
    </div>
</section>

<section class="band">
    <div class="wrap split" style="align-items:start">
        <div>
            <h2 style="font-size:clamp(40px,5vw,64px)">How joining works</h2>
            <ul class="ticks">
                <li>Send your details below. It takes a minute.</li>
                <li>We call you within two working days to set up courts, hours, prices and your cancel rule.</li>
                <li>Your pin turns red on the map and players can book straight away.</li>
                <li>No setup fee. Bookings are paid online before players arrive.</li>
            </ul>
        </div>
        <form class="form-card" method="post" action="{{ route('owners.store') }}">
            @csrf
            @if ($listing)
                <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                <div class="claim-note">You're claiming <b>{{ $listing->name }}</b>{{ $listing->area ? ', '.$listing->area : '' }} from the court map.</div>
            @endif
            <div class="form-grid">
                <div class="sm-field full"><label for="venue_name">Venue name</label>
                    <input class="sm-input" id="venue_name" name="venue_name" value="{{ old('venue_name', $listing?->name) }}" required maxlength="120">
                    @error('venue_name')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field"><label for="area">Town or area</label>
                    <input class="sm-input" id="area" name="area" value="{{ old('area', $listing?->area) }}" maxlength="80"></div>
                <div class="sm-field"><label for="sports">Sports</label>
                    <input class="sm-input" id="sports" name="sports" value="{{ old('sports', $listing ? collect($listing->sports)->map(fn ($s) => $sports[$s] ?? $s)->implode(', ') : '') }}" placeholder="Badminton, futsal" maxlength="160"></div>
                <div class="sm-field"><label for="owner_name">Your name</label>
                    <input class="sm-input" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required maxlength="80" autocomplete="name">
                    @error('owner_name')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field"><label for="phone">Mobile number</label>
                    <input class="sm-input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" placeholder="07X XXX XXXX" autocomplete="tel">
                    @error('phone')<span class="err">Enter a valid phone number.</span>@enderror</div>
                <div class="sm-field full"><label for="email">Email <span class="sm-meta">(optional)</span></label>
                    <input class="sm-input" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="120" autocomplete="email">
                    @error('email')<span class="err">{{ $message }}</span>@enderror</div>
                <div class="sm-field full"><label for="message">Anything we should know? <span class="sm-meta">(optional)</span></label>
                    <textarea class="sm-input" id="message" name="message" maxlength="1000" placeholder="Number of courts, opening hours, best time to call">{{ old('message') }}</textarea></div>
            </div>
            <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">{{ $listing ? 'Claim this venue' : 'List my court' }}</button>
            <p class="sm-help" style="margin:0">We only use these details to contact you about joining Sports Mate.</p>
        </form>
    </div>
</section>
@endsection
