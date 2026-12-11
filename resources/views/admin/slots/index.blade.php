@extends('admin.layout')
@section('title', 'Schedule')
@section('content')
<div class="head"><h1 class="h1">Schedule &amp; slots</h1></div>
<form class="filters" method="get">
    <div class="sm-field"><label for="venue">Venue</label><select class="sm-input" id="venue" name="venue" onchange="this.form.submit()">@foreach ($venues as $v)<option value="{{ $v->slug }}" @selected($venue?->id === $v->id)>{{ $v->name }}</option>@endforeach</select></div>
    <div class="sm-field"><label for="date">Date</label><input class="sm-input" id="date" type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()"></div>
    <a class="sm-btn" href="{{ request()->fullUrlWithQuery(['date' => $date->copy()->subDay()->toDateString()]) }}">Previous day</a>
    <a class="sm-btn" href="{{ request()->fullUrlWithQuery(['date' => $date->copy()->addDay()->toDateString()]) }}">Next day</a>
</form>
@if ($venue)
<section class="panel">
    <h2>{{ $venue->name }} · {{ $date->format('D j M') }}</h2>
    <div class="body tbl-wrap">
        <table class="sched">
            <tr><th></th>@for ($h = $venue->opens_at; $h < $venue->closes_at; $h++)<th class="sm-meta">{{ format_hour($h) }}</th>@endfor</tr>
            @foreach ($grid as $row)
            <tr>
                <td class="court">{{ $row['court']->name }} <span class="sm-meta">{{ $row['court']->sport->name }}</span></td>
                @foreach ($row['cells'] as $h => $cell)
                    @if ($cell['type'] === 'booking')
                        <td class="c booking {{ $cell['b']->status === 'pending_venue' ? 'wait' : '' }}" title="{{ $cell['b']->reference }}"><a href="{{ route('admin.bookings.show', $cell['b']) }}">{{ $cell['first'] ? ($cell['b']->user->name ?: $cell['b']->user->phone) : '·' }}</a></td>
                    @elseif ($cell['type'] === 'block')
                        <td class="c block" title="{{ $cell['x']->reason }}">Closed</td>
                    @else
                        <td class="c free"></td>
                    @endif
                @endforeach
            </tr>
            @endforeach
        </table>
        <div class="sm-legend"><span><i></i>Open</span><span><i style="background:var(--red-soft);border-color:var(--red-soft)"></i>Booked</span><span><i class="bk"></i>Closed by you</span></div>
    </div>
</section>

<section class="panel">
    <h2>Close slots</h2>
    <form class="body" method="post" action="{{ route('admin.slots.store') }}">
        @csrf
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <div class="filters">
            <div class="sm-field"><label>Court</label><select class="sm-input" name="court_id"><option value="">Whole venue</option>@foreach ($grid as $row)<option value="{{ $row['court']->id }}">{{ $row['court']->name }}</option>@endforeach</select></div>
            <div class="sm-field"><label>Date</label><input class="sm-input" type="date" name="date" value="{{ $date->toDateString() }}" required></div>
            <div class="sm-field"><label>From</label><select class="sm-input" name="start_hour">@for ($h = $venue->opens_at; $h < $venue->closes_at; $h++)<option value="{{ $h }}">{{ format_hour($h) }}</option>@endfor</select></div>
            <div class="sm-field"><label>To</label><select class="sm-input" name="end_hour">@for ($h = $venue->opens_at + 1; $h <= $venue->closes_at; $h++)<option value="{{ $h }}" @selected($h === $venue->closes_at)>{{ format_hour($h) }}</option>@endfor</select></div>
            <div class="sm-field"><label>Reason</label><input class="sm-input" name="reason" placeholder="Maintenance, tournament…"></div>
            <button class="sm-btn sm-btn-primary" type="submit">Close slots</button>
        </div>
        @if ($blocks->count())
        <table>
            <tr><th>Closed</th><th>Court</th><th>Reason</th><th></th></tr>
            @foreach ($blocks as $x)
            <tr><td>{{ format_hour($x->start_hour) }} – {{ format_hour($x->end_hour) }}</td><td>{{ $x->court?->name ?? 'Whole venue' }}</td><td>{{ $x->reason }}</td>
                <td class="num"><button class="sm-btn sm-btn-ghost" type="submit" form="unblock-{{ $x->id }}">Reopen</button></td></tr>
            @endforeach
        </table>
        @endif
    </form>
    @foreach ($blocks as $x)<form id="unblock-{{ $x->id }}" method="post" action="{{ route('admin.slots.destroy', $x) }}">@csrf @method('delete')</form>@endforeach
</section>
@else
<p class="sm-meta">Add a venue first.</p>
@endif
@endsection
