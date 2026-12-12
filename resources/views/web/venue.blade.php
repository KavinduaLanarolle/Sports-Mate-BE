@extends('layouts.app')
@section('title', $venue->name)
@section('body_class', 'has-bar')
@section('content')
@php($link = fn (array $p) => route('venue', array_merge(['venue' => $venue, 'sport' => $sport?->slug, 'date' => $date->toDateString(), 'court' => $court], $p)))
<div class="wrap">
    @include('partials.steps', ['step' => 2])
    <div class="two" style="padding-top: var(--space-4)">
        <section class="sticky sm-col">
            <a class="sm-back" href="{{ route('book', ['sport' => $sport?->slug, 'date' => $date->toDateString()]) }}">
                <svg class="sm-ico" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg> All courts</a>
            <div class="sm-venue">
                <div class="sm-venue-art {{ $venue->photo_url ? 'photo' : '' }}" @if($venue->photo_url) style="background-image:url('{{ $venue->photo_url }}')" @endif></div>
                <div class="sm-venue-body">
                    <h1 class="h1" style="font-size:36px;line-height:36px">{{ $venue->name }}</h1>
                    <div class="sm-meta">{{ $venue->address ?: $venue->area }}</div>
                    <div class="sm-row">
                        <span class="sm-badge sm-badge-plain">Open {{ format_hour($venue->opens_at) }} – {{ format_hour($venue->closes_at) }}</span>
                        <span class="sm-badge sm-badge-red sm-badge-plain">Free cancel until {{ $venue->free_cancel_hours }} hrs before</span>
                        @if ($venue->requires_approval)<span class="sm-badge sm-badge-wait">Venue confirms within {{ $venue->approval_reply_minutes }} min</span>@endif
                    </div>
                    @if ($venue->description)<p style="margin:0">{{ $venue->description }}</p>@endif
                    @if ($venue->lat && $venue->lng)
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $venue->lat }},{{ $venue->lng }}" target="_blank" rel="noopener">Directions</a>
                    @endif
                </div>
            </div>
        </section>

        <section class="sm-col" aria-labelledby="pick">
            <h2 class="sm-h" id="pick">Pick your time</h2>
            @if ($sports->count() > 1)
                <div class="chips" role="group" aria-label="Sport">
                    @foreach ($sports as $s)
                        <a class="sm-chip" href="{{ $link(['sport' => $s->slug, 'court' => null]) }}" aria-pressed="{{ $sport?->id === $s->id ? 'true' : 'false' }}">{{ $s->name }}</a>
                    @endforeach
                </div>
            @endif
            @include('partials.dates', ['link' => fn ($d) => $link(['date' => $d])])

            <div class="sm-field">
                <label for="court">Court</label>
                <select class="sm-input select" id="court" onchange="location.href=this.value">
                    <option value="{{ $link(['court' => null]) }}">Any free court</option>
                    @foreach ($courts as $c)
                        <option value="{{ $link(['court' => $c->id]) }}" @selected($court === $c->id)>{{ $c->name }} · {{ $c->indoor ? 'Indoor' : 'Outdoor' }} · {{ lkr($c->price_per_hour) }}/hr</option>
                    @endforeach
                </select>
            </div>

            @error('start')<p class="err" role="alert">{{ $message }}</p>@enderror
            <div class="sm-slots" id="slots" role="group" aria-label="Start times">
                @foreach ($slots as $s)
                    @php($open = $court ? in_array($court, $s['free_court_ids']) : count($s['free_court_ids']) > 0)
                    <button type="button" class="sm-slot" data-hour="{{ $s['hour'] }}" aria-pressed="false" @disabled(! $open)>
                        {{ $s['label'] }}
                        @if ($open && ! $court && $s['state'] === 'last')<small>1 left</small>@endif
                    </button>
                @endforeach
            </div>
            <div class="sm-legend"><span><i></i>Open</span><span><i class="sel"></i>Your time</span><span><i class="bk"></i>Taken</span></div>
            <p class="sm-help">Tap a start time, then tap the next slot to make it longer (up to 4 hours).</p>
        </section>
    </div>
</div>

<form class="bar-fixed" method="get" action="{{ route('checkout') }}" id="bar">
    <input type="hidden" name="venue" value="{{ $venue->slug }}">
    <input type="hidden" name="sport" value="{{ $sport?->slug }}">
    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <input type="hidden" name="start" id="f-start">
    <input type="hidden" name="end" id="f-end">
    @if ($court)<input type="hidden" name="court" value="{{ $court }}">@endif
    <div class="sm-bar">
        <div class="sm-bar-sum" aria-live="polite"><b id="b-total">Pick a time</b><span id="b-time">{{ $date->format('D j M') }}</span></div>
        <button class="sm-btn sm-btn-primary" id="b-go" type="submit" disabled>Continue</button>
    </div>
</form>
@endsection

@push('scripts')
@php($courtsJson = $courts->map(fn ($c) => ['id' => $c->id, 'p' => $c->price_per_hour, 'pp' => $c->peak_price_per_hour, 'pf' => $c->peak_from])->values()->toJson())
<script>
(() => {
    const slots = @json($slots);
    const courts = {!! $courtsJson !!};
    const only = @json($court);
    const dateLabel = @json($date->format('D j M'));
    const preset = @json($start);
    const byHour = Object.fromEntries(slots.map(s => [s.hour, s]));
    const fmt = h => { const d = new Date(2000, 0, 1, 0, 0); d.setHours(h); return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }); };
    const lkr = n => 'LKR ' + n.toLocaleString('en-US');
    const price = (c, h) => (c.pp && c.pf !== null && h >= c.pf) ? c.pp : c.p;
    let start = null, end = null;

    function candidates(a, b) {
        let ids = courts.map(c => c.id).filter(id => !only || id === only);
        for (let h = a; h < b; h++) { const s = byHour[h]; ids = s ? ids.filter(id => s.free_court_ids.includes(id)) : []; }
        return courts.filter(c => ids.includes(c.id));
    }
    function cost(a, b) {
        const cs = candidates(a, b);
        if (!cs.length) return null;
        return Math.min(...cs.map(c => { let t = 0; for (let h = a; h < b; h++) t += price(c, h); return t; }));
    }
    function render() {
        document.querySelectorAll('#slots .sm-slot').forEach(el => {
            const h = +el.dataset.hour;
            el.setAttribute('aria-pressed', start !== null && h >= start && h < end ? 'true' : 'false');
        });
        const go = document.getElementById('b-go');
        if (start === null) {
            document.getElementById('b-total').textContent = 'Pick a time';
            document.getElementById('b-time').textContent = dateLabel;
            go.disabled = true; return;
        }
        const hrs = end - start;
        document.getElementById('b-total').textContent = lkr(cost(start, end));
        document.getElementById('b-time').textContent = `${dateLabel} · ${fmt(start)} – ${fmt(end)} · ${hrs} hr${hrs > 1 ? 's' : ''}`;
        document.getElementById('f-start').value = start;
        document.getElementById('f-end').value = end;
        go.disabled = false;
    }
    function tap(h) {
        if (start !== null && h === end && end - start < 4 && cost(start, h + 1) !== null) { end = h + 1; }
        else if (start !== null && h === start - 1 && end - start < 4 && cost(h, end) !== null) { start = h; }
        else if (start !== null && h >= start && h < end) {
            if (end - start === 1) { start = end = null; }
            else if (h === end - 1) { end--; } else if (h === start) { start++; } else { start = h; end = h + 1; }
        }
        else { start = h; end = h + 1; }
        render();
    }
    document.getElementById('slots').addEventListener('click', e => {
        const b = e.target.closest('.sm-slot'); if (b && !b.disabled) tap(+b.dataset.hour);
    });
    if (preset !== null && byHour[preset] && cost(preset, preset + 1) !== null) { start = preset; end = preset + 1; }
    render();
})();
</script>
@endpush
