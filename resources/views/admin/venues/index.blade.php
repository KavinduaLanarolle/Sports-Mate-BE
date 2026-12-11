@extends('admin.layout')
@section('title', 'Venues')
@section('content')
<div class="head"><h1 class="h1">Venues &amp; courts</h1><a class="sm-btn sm-btn-primary" href="{{ route('admin.venues.create') }}">Add venue</a></div>
<section class="panel"><div class="tbl-wrap"><table>
    <tr><th>Venue</th><th>Area</th><th>Hours</th><th class="num">Courts</th><th>Booking</th><th>Status</th><th></th></tr>
    @forelse ($venues as $v)
    <tr>
        <td><a href="{{ route('admin.venues.edit', $v) }}"><b>{{ $v->name }}</b></a></td>
        <td>{{ $v->area }}</td>
        <td>{{ format_hour($v->opens_at) }} – {{ format_hour($v->closes_at) }}</td>
        <td class="num">{{ $v->courts_count }}</td>
        <td>{{ $v->requires_approval ? 'Venue confirms' : 'Instant' }}</td>
        <td><span class="sm-badge {{ $v->is_active ? 'sm-badge-ok' : 'sm-badge-off' }}">{{ $v->is_active ? 'Live' : 'Hidden' }}</span></td>
        <td class="num"><a href="{{ route('admin.slots', ['venue' => $v->slug]) }}">Schedule</a></td>
    </tr>
    @empty
    <tr><td colspan="7" class="sm-meta">No venues yet.</td></tr>
    @endforelse
</table></div></section>
@endsection
