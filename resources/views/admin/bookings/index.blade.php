@extends('admin.layout')
@section('title', 'Bookings')
@section('content')
<div class="head"><h1 class="h1">Bookings</h1></div>
<form class="filters" method="get">
    <div class="sm-field"><label for="q">Search</label><input class="sm-input" id="q" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Ref, phone or name"></div>
    <div class="sm-field"><label for="status">Status</label><select class="sm-input" id="status" name="status">
        <option value="">All</option>
        @foreach (['pending_venue' => 'Waiting for venue', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'pending_payment' => 'Unpaid holds'] as $k => $l)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $l }}</option>@endforeach
    </select></div>
    <div class="sm-field"><label for="venue">Venue</label><select class="sm-input" id="venue" name="venue"><option value="">All</option>@foreach ($venues as $v)<option value="{{ $v->slug }}" @selected(($f['venue'] ?? '') === $v->slug)>{{ $v->name }}</option>@endforeach</select></div>
    <div class="sm-field"><label for="from">From</label><input class="sm-input" type="date" id="from" name="from" value="{{ $f['from'] ?? '' }}"></div>
    <div class="sm-field"><label for="to">To</label><input class="sm-input" type="date" id="to" name="to" value="{{ $f['to'] ?? '' }}"></div>
    <button class="sm-btn" type="submit">Filter</button>
</form>
<section class="panel"><div class="tbl-wrap"><table>
    <tr><th>Ref</th><th>When</th><th>Venue · court</th><th>Player</th><th>Status</th><th class="num">Amount</th><th></th></tr>
    @forelse ($bookings as $b)
    <tr>
        <td><a href="{{ route('admin.bookings.show', $b) }}"><b>{{ $b->reference }}</b></a></td>
        <td>{{ $b->date->format('D j M') }} · {{ $b->timeLabel() }}</td>
        <td>{{ $b->court->venue->name }} · {{ $b->court->name }}</td>
        <td>{{ $b->user->name ?: '—' }} <span class="sm-meta">{{ $b->user->phone }}</span></td>
        <td>@include('admin.partials.badge', ['b' => $b])</td>
        <td class="num">{{ lkr($b->amount) }}</td>
        <td class="num">@if ($b->status === 'pending_venue')<form class="inline" method="post" action="{{ route('admin.bookings.approve', $b) }}">@csrf<button class="sm-btn sm-btn-soft" type="submit">Confirm</button></form>@endif</td>
    </tr>
    @empty
    <tr><td colspan="7" class="sm-meta">No bookings match.</td></tr>
    @endforelse
</table></div></section>
<div class="pager">
    @if ($bookings->previousPageUrl())<a class="sm-btn" href="{{ $bookings->previousPageUrl() }}">Previous</a>@endif
    <span>Page {{ $bookings->currentPage() }} of {{ $bookings->lastPage() }}</span>
    @if ($bookings->nextPageUrl())<a class="sm-btn" href="{{ $bookings->nextPageUrl() }}">Next</a>@endif
</div>
@endsection
