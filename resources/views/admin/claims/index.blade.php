@extends('admin.layout')
@section('title', 'Owner requests')
@section('content')
<div class="head"><h1 class="h1">Owner requests</h1></div>
<p class="sm-meta">Owners who claimed a court on the map or asked to list a new one. Call them, then add their venue under Venues &amp; courts and link it on the Court map.</p>
<section class="panel"><div class="tbl-wrap"><table>
    <tr><th>Received</th><th>Venue</th><th>Owner</th><th>Sports</th><th>Note</th><th>Status</th><th></th></tr>
    @forelse ($claims as $c)
    <tr>
        <td>{{ $c->created_at->format('j M, g:i a') }}</td>
        <td><b>{{ $c->venue_name }}</b><br><span class="sm-meta">{{ $c->area }}@if($c->listing) · claims a map listing @else · new court @endif</span></td>
        <td>{{ $c->owner_name }}<br><a href="tel:{{ $c->phone }}">{{ $c->phone }}</a>@if($c->email)<br><a href="mailto:{{ $c->email }}">{{ $c->email }}</a>@endif</td>
        <td>{{ $c->sports }}</td>
        <td style="max-width:280px">{{ $c->message }}</td>
        <td><form id="c-{{ $c->id }}" method="post" action="{{ route('admin.claims.update', $c) }}">@csrf @method('put')
            <select class="sm-input" name="status">@foreach (\App\Models\VenueClaim::STATUSES as $s)<option value="{{ $s }}" @selected($c->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></form></td>
        <td class="num"><button class="sm-btn sm-btn-soft" form="c-{{ $c->id }}" type="submit">Save</button></td>
    </tr>
    @empty
    <tr><td colspan="7" class="sm-meta">No requests yet. Owners send them from the “For court owners” page.</td></tr>
    @endforelse
</table></div></section>
@include('admin.partials.pager', ['p' => $claims])
@endsection
