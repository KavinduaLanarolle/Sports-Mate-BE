@extends('admin.layout')
@section('title', 'Sports')
@section('content')
<div class="head"><h1 class="h1">Sports</h1></div>
<section class="panel"><div class="tbl-wrap"><table>
    <tr><th>Name</th><th>Order</th><th class="num">Courts</th><th></th></tr>
    @foreach ($sports as $s)
    <tr>
        <td><form id="s-{{ $s->id }}" method="post" action="{{ route('admin.sports.update', $s) }}">@csrf @method('put')<input class="sm-input" name="name" value="{{ $s->name }}" required></form></td>
        <td><input class="sm-input" form="s-{{ $s->id }}" name="sort" type="number" min="0" value="{{ $s->sort }}" style="width:90px"></td>
        <td class="num">{{ $s->courts_count }}</td>
        <td class="num"><button class="sm-btn" form="s-{{ $s->id }}" type="submit">Save</button>
            @if (! $s->courts_count)<form class="inline" method="post" action="{{ route('admin.sports.destroy', $s) }}">@csrf @method('delete')<button class="sm-btn sm-btn-ghost" type="submit">Delete</button></form>@endif</td>
    </tr>
    @endforeach
    <tr>
        <td><form id="s-new" method="post" action="{{ route('admin.sports.store') }}">@csrf<input class="sm-input" name="name" placeholder="New sport" required></form></td>
        <td><input class="sm-input" form="s-new" name="sort" type="number" min="0" value="{{ $sports->count() }}" style="width:90px"></td>
        <td></td><td class="num"><button class="sm-btn sm-btn-soft" form="s-new" type="submit">Add sport</button></td>
    </tr>
</table></div></section>
@endsection
