@extends('admin.layout')
@section('title', $venue->exists ? $venue->name : 'Add venue')
@section('content')
<div class="head">
    <h1 class="h1">{{ $venue->exists ? $venue->name : 'Add venue' }}</h1>
    @if ($venue->exists)<a class="sm-btn" href="{{ route('venue', $venue) }}" target="_blank">View on site</a>@endif
</div>
<form class="panel" method="post" action="{{ $venue->exists ? route('admin.venues.update', $venue) : route('admin.venues.store') }}">
    @csrf @if ($venue->exists) @method('put') @endif
    <h2>Details</h2>
    <div class="body">
        <div class="grid2">
            <div class="sm-field"><label for="name">Name</label><input class="sm-input" id="name" name="name" value="{{ old('name', $venue->name) }}" required></div>
            <div class="sm-field"><label for="area">Area</label><input class="sm-input" id="area" name="area" value="{{ old('area', $venue->area) }}" placeholder="Nugegoda" required></div>
            <div class="sm-field"><label for="phone">Phone</label><input class="sm-input" id="phone" name="phone" value="{{ old('phone', $venue->phone) }}"></div>
            <div class="sm-field"><label for="photo_url">Photo URL</label><input class="sm-input" id="photo_url" name="photo_url" value="{{ old('photo_url', $venue->photo_url) }}" placeholder="https://"></div>
        </div>
        <div class="sm-field"><label for="address">Address</label><input class="sm-input" id="address" name="address" value="{{ old('address', $venue->address) }}"></div>
        <div class="grid2">
            <div class="sm-field"><label for="lat">Latitude</label><input class="sm-input" id="lat" name="lat" value="{{ old('lat', $venue->lat) }}" inputmode="decimal"></div>
            <div class="sm-field"><label for="lng">Longitude</label><input class="sm-input" id="lng" name="lng" value="{{ old('lng', $venue->lng) }}" inputmode="decimal"></div>
            <div class="sm-field"><label for="opens_at">Opens (hour)</label>
                <select class="sm-input" id="opens_at" name="opens_at">@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}" @selected(old('opens_at', $venue->opens_at) == $h)>{{ format_hour($h) }}</option>@endfor</select></div>
            <div class="sm-field"><label for="closes_at">Closes (hour)</label>
                <select class="sm-input" id="closes_at" name="closes_at">@for ($h = 1; $h <= 24; $h++)<option value="{{ $h }}" @selected(old('closes_at', $venue->closes_at) == $h)>{{ $h === 24 ? 'Midnight' : format_hour($h) }}</option>@endfor</select></div>
            <div class="sm-field"><label for="free_cancel_hours">Free cancel (hours before)</label><input class="sm-input" id="free_cancel_hours" name="free_cancel_hours" type="number" min="0" max="72" value="{{ old('free_cancel_hours', $venue->free_cancel_hours) }}"></div>
            <div class="sm-field"><label for="approval_reply_minutes">Approval reply time (min)</label><input class="sm-input" id="approval_reply_minutes" name="approval_reply_minutes" type="number" min="5" max="1440" value="{{ old('approval_reply_minutes', $venue->approval_reply_minutes) }}"></div>
        </div>
        <div class="sm-field"><label for="description">Description</label><textarea class="sm-input" id="description" name="description" rows="3" style="padding:12px 16px">{{ old('description', $venue->description) }}</textarea></div>
        <label class="check"><input type="checkbox" name="requires_approval" value="1" @checked(old('requires_approval', $venue->requires_approval))> Venue confirms each booking by hand (players see "Waiting for venue")</label>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $venue->is_active))> Live on the booking site</label>
        <div class="sm-row"><button class="sm-btn sm-btn-primary" type="submit">{{ $venue->exists ? 'Save' : 'Add venue' }}</button></div>
    </div>
</form>

@if ($venue->exists)
<section class="panel">
    <h2>Courts</h2>
    <div class="body" style="gap:0">
        @foreach ($venue->courts as $c)
        <form class="court-row" method="post" action="{{ route('admin.courts.update', [$venue, $c]) }}">
            @csrf @method('put')
            <div class="sm-field"><label>Name</label><input class="sm-input" name="name" value="{{ $c->name }}" required></div>
            <div class="sm-field"><label>Sport</label><select class="sm-input" name="sport_id">@foreach ($sports as $s)<option value="{{ $s->id }}" @selected($c->sport_id === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="sm-field"><label>LKR / hour</label><input class="sm-input" name="price_per_hour" type="number" min="0" value="{{ $c->price_per_hour }}" required></div>
            <div class="sm-field"><label>Peak LKR / hr</label><input class="sm-input" name="peak_price_per_hour" type="number" min="0" value="{{ $c->peak_price_per_hour }}"></div>
            <div class="sm-field"><label>Peak from</label><select class="sm-input" name="peak_from"><option value="">—</option>@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}" @selected($c->peak_from === $h)>{{ format_hour($h) }}</option>@endfor</select></div>
            <label class="check"><input type="checkbox" name="indoor" value="1" @checked($c->indoor)> Indoor</label>
            <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> On</label>
            <div class="sm-row" style="gap:4px"><button class="sm-btn" type="submit">Save</button>
                <button class="sm-btn sm-btn-ghost" type="submit" form="del-{{ $c->id }}">Delete</button></div>
        </form>
        <form id="del-{{ $c->id }}" method="post" action="{{ route('admin.courts.destroy', [$venue, $c]) }}" onsubmit="return confirm('Delete {{ $c->name }}?')">@csrf @method('delete')</form>
        @endforeach

        <form class="court-row" method="post" action="{{ route('admin.courts.store', $venue) }}">
            @csrf
            <div class="sm-field"><label>New court</label><input class="sm-input" name="name" placeholder="Court {{ $venue->courts->count() + 1 }}" required></div>
            <div class="sm-field"><label>Sport</label><select class="sm-input" name="sport_id">@foreach ($sports as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div class="sm-field"><label>LKR / hour</label><input class="sm-input" name="price_per_hour" type="number" min="0" required></div>
            <div class="sm-field"><label>Peak LKR / hr</label><input class="sm-input" name="peak_price_per_hour" type="number" min="0"></div>
            <div class="sm-field"><label>Peak from</label><select class="sm-input" name="peak_from"><option value="">—</option>@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}">{{ format_hour($h) }}</option>@endfor</select></div>
            <label class="check"><input type="checkbox" name="indoor" value="1" checked> Indoor</label>
            <input type="hidden" name="is_active" value="1"><span></span>
            <button class="sm-btn sm-btn-soft" type="submit">Add court</button>
        </form>
    </div>
</section>
<form method="post" action="{{ route('admin.venues.destroy', $venue) }}" onsubmit="return confirm('Delete {{ $venue->name }}? Venues with bookings are hidden instead.')">
    @csrf @method('delete')<button class="sm-btn sm-btn-ghost" type="submit">Delete venue</button>
</form>
@endif
@endsection
