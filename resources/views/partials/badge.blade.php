@php($cls = ['confirmed' => 'sm-badge-ok', 'waiting' => 'sm-badge-wait', 'playing' => 'sm-badge-red', 'cancelled' => 'sm-badge-off', 'unpaid' => 'sm-badge-wait'][$b->displayState()])
<span class="sm-badge {{ $cls }}">{{ $b->displayLabel() }}</span>
@if ($b->repeats_weekly)<span class="sm-badge sm-badge-plain sm-badge-repeat">Repeats weekly</span>@endif
