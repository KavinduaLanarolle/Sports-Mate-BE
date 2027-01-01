@extends('layouts.app')
@section('title', 'For court owners')
@section('description', 'List your sports court on Sports Mate for free and take bookings online.')
@section('content')
<section class="hero" style="padding-bottom:0">
    <div class="wrap">
        <p class="eyebrow">For court owners</p>
        <h1>Fill every<br><span class="muted">empty hour.</span></h1>
        <p class="lede">Players across Sri Lanka already find courts on our map. Put yours up in five minutes and take paid bookings today. The first {{ config('sportsmate.owners.trial_days') }} days are free.</p>
        <div class="sm-row" style="margin-top:28px;gap:14px;flex-wrap:wrap;justify-content:center">
            <a class="sm-btn sm-btn-primary" href="{{ route('owner.join', $listing ? ['listing' => $listing->id] : []) }}">{{ $listing ? 'Claim '.$listing->name : 'Start your free trial' }}</a>
            @auth @if (auth()->user()->venues()->exists())<a class="sm-btn" href="{{ route('owner.dashboard') }}">Open your dashboard</a>@endif @endauth
        </div>
    </div>
</section>

<section class="band">
    <div class="wrap">
        <h2 style="font-size:clamp(32px,4vw,48px)">How it works</h2>
        <div class="owner-steps">
            <div><span>1</span><b>Sign up with your email</b><p>No password. We email you a code.</p></div>
            <div><span>2</span><b>Add your courts</b><p>Sports, number of courts, price per hour and opening hours. That's all.</p></div>
            <div><span>3</span><b>Take bookings</b><p>Your pin turns red on the map and players pay online before they arrive.</p></div>
            <div><span>4</span><b>Free for {{ config('sportsmate.owners.trial_days') }} days</b><p>Then {{ lkr(config('sportsmate.owners.monthly_fee')) }} a month by bank transfer. Upload the receipt in your dashboard.</p></div>
        </div>
    </div>
</section>

<section class="band soft">
    <div class="wrap split" style="align-items:start">
        <div>
            <h2 style="font-size:clamp(28px,3.4vw,40px)">Rather talk to us first?</h2>
            <p class="lede">Leave your number and we'll call you within two working days to set it up with you.</p>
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
            <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">{{ $listing ? 'Claim this venue' : 'Call me' }}</button>
            <p class="sm-help" style="margin:0">We only use these details to contact you about joining Sports Mate.</p>
        </form>
    </div>
</section>
@endsection
