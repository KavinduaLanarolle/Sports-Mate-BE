@extends('admin.layout')
@section('title', 'Court map')
@section('content')
<div class="head">
    <h1 class="h1">Court map</h1>
    <form method="post" action="{{ route('admin.listings.import') }}">@csrf<button class="sm-btn sm-btn-primary" type="submit">Refresh from OpenStreetMap</button></form>
</div>
<div class="stats">
    <div class="stat"><span>Courts on the map</span><b>{{ $total - $hidden }}</b></div>
    <div class="stat"><span>Hidden</span><b>{{ $hidden }}</b></div>
    <div class="stat"><span>Linked to a partner venue</span><b>{{ $linked }}</b></div>
</div>
<p class="sm-meta">Courts come from OpenStreetMap (© OpenStreetMap contributors, ODbL). The map refreshes every Monday. Hide anything that isn't a bookable court, and link a court to its venue once the owner joins so it shows as bookable.</p>
<form class="filters" method="get"><input class="sm-input" name="q" value="{{ $q }}" placeholder="Name or area"><button class="sm-btn sm-btn-soft" type="submit">Search</button></form>
<section class="panel"><div class="tbl-wrap"><table>
    <tr><th>Court</th><th>Area</th><th>Sports</th><th>Contact</th><th>Partner venue</th><th>Show</th><th></th></tr>
    @forelse ($listings as $l)
    <tr>
        <td><b>{{ $l->name }}</b><br><a class="sm-meta" href="https://www.openstreetmap.org/?mlat={{ $l->lat }}&mlon={{ $l->lng }}#map=17/{{ $l->lat }}/{{ $l->lng }}" target="_blank" rel="noopener">{{ $l->source === 'osm' ? 'OpenStreetMap' : 'Added by hand' }}</a></td>
        <td>{{ $l->area ?? '–' }}</td>
        <td>{{ collect($l->sports)->map(fn ($s) => \App\Services\Directory\CourtMap::SPORTS[$s] ?? $s)->implode(', ') }}</td>
        <td>{{ $l->phone ?? '' }}@if($l->website)<br><a href="{{ $l->website }}" target="_blank" rel="noopener nofollow">Website</a>@endif</td>
        <td><form id="l-{{ $l->id }}" method="post" action="{{ route('admin.listings.update', $l) }}">@csrf @method('put')
            <select class="sm-input" name="venue_id"><option value="">Not a partner</option>@foreach ($venues as $v)<option value="{{ $v->id }}" @selected($l->venue_id === $v->id)>{{ $v->name }}</option>@endforeach</select></form></td>
        <td><label class="check"><input type="checkbox" form="l-{{ $l->id }}" name="is_hidden" value="1" @checked($l->is_hidden)> Hide</label></td>
        <td class="num"><button class="sm-btn sm-btn-soft" form="l-{{ $l->id }}" type="submit">Save</button></td>
    </tr>
    @empty
    <tr><td colspan="7" class="sm-meta">No courts yet. Press “Refresh from OpenStreetMap” to load courts across Sri Lanka.</td></tr>
    @endforelse
</table></div></section>
@include('admin.partials.pager', ['p' => $listings])
@endsection
