@extends('admin.layout')
@section('title', 'Today')
@section('content')
<div class="head"><h1 class="h1">Today</h1><span class="sm-meta">{{ today()->format('l j F Y') }}</span></div>
<div class="stats">
    @foreach ($stats as $k => $v)<div class="stat"><span>{{ $k }}</span><b>{{ $v }}</b></div>@endforeach
</div>
@if ($waiting->count())
<section class="panel">
    <h2>Waiting for you</h2>
    <div class="tbl-wrap"><table>
        <tr><th>When</th><th>Venue · court</th><th>Player</th><th class="num">Amount</th><th></th></tr>
        @foreach ($waiting as $b)
        <tr>
            <td>{{ $b->date->format('D j M') }} · {{ $b->timeLabel() }}</td>
            <td>{{ $b->court->venue->name }} · {{ $b->court->name }}</td>
            <td>{{ $b->user->name ?: '—' }} <span class="sm-meta">{{ $b->user->phone }}</span></td>
            <td class="num">{{ lkr($b->amount) }}</td>
            <td class="num">
                <form class="inline" method="post" action="{{ route('admin.bookings.approve', $b) }}">@csrf<button class="sm-btn sm-btn-soft" type="submit">Confirm</button></form>
                <a class="sm-btn sm-btn-ghost" href="{{ route('admin.bookings.show', $b) }}">Open</a>
            </td>
        </tr>
        @endforeach
    </table></div>
</section>
@endif
<section class="panel">
    <h2>Games today</h2>
    <div class="tbl-wrap"><table>
        <tr><th>Time</th><th>Venue · court</th><th>Sport</th><th>Player</th><th>Status</th><th class="num">Amount</th></tr>
        @forelse ($today as $b)
        <tr>
            <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->timeLabel() }}</a></td>
            <td>{{ $b->court->venue->name }} · {{ $b->court->name }}</td>
            <td>{{ $b->court->sport->name }}</td>
            <td>{{ $b->user->name ?: $b->user->phone }}</td>
            <td>@include('admin.partials.badge', ['b' => $b])</td>
            <td class="num">{{ lkr($b->amount) }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="sm-meta">No games booked for today yet.</td></tr>
        @endforelse
    </table></div>
</section>
@endsection
