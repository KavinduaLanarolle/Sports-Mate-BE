{{-- $date (Carbon), $link (callable date string => url) --}}
<div class="sm-dates" role="group" aria-label="Date">
    @for ($i = 0; $i < 14; $i++)
        @php($d = today()->addDays($i))
        <a class="sm-date" href="{{ $link($d->toDateString()) }}" aria-pressed="{{ $d->isSameDay($date) ? 'true' : 'false' }}">
            <small>{{ $i === 0 ? 'Today' : $d->format('D') }}</small><b>{{ $d->format('j') }}</b>
        </a>
    @endfor
</div>
