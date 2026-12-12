@extends('layouts.app')
@section('title', $venue->name.' · Owner')
@section('content')
@php($state = $venue->planState())
@php($ends = $venue->planEndsAt())
@php($pending = $payments->firstWhere('status', 'pending'))
<div class="wrap">
    <section class="page-head">
        <p class="eyebrow">Your venue</p>
        <h1 class="h1">{{ $venue->name }}</h1>
        <p class="lede">{{ $venue->area }} · {{ $venue->courts->count() }} court{{ $venue->courts->count() === 1 ? '' : 's' }} · {{ format_hour($venue->opens_at) }} to {{ $venue->closes_at === 24 ? 'midnight' : format_hour($venue->closes_at) }}</p>
        <div class="sm-row" style="gap:10px;flex-wrap:wrap">
            @if ($venue->isLive())<a class="sm-btn" href="{{ route('venue', $venue) }}">See your page</a>@endif
            @if ($venues->count() > 1)
                @foreach ($venues->where('id', '!=', $venue->id) as $v)<a class="sm-btn sm-btn-ghost" href="{{ route('owner.dashboard', ['venue' => $v->id]) }}">{{ $v->name }}</a>@endforeach
            @endif
            <a class="sm-btn sm-btn-ghost" href="{{ route('owner.join', ['another' => 1]) }}">Add another venue</a>
        </div>
    </section>

    <section class="plan">
        <div>
            @switch($state)
                @case('trial')
                    <span class="pill ok">Free trial</span>
                    <div class="plan-state" style="margin-top:10px">{{ max(1, (int) floor(now()->floatDiffInDays($ends))) }} days left</div>
                    <p class="sm-meta" style="margin:6px 0 0">Your trial ends on {{ $ends->format('j F') }}. Pay any time before then to keep taking bookings.</p>
                    @break
                @case('paid')
                    <span class="pill ok">Active</span>
                    <div class="plan-state" style="margin-top:10px">Paid until {{ $ends->format('j F Y') }}</div>
                    <p class="sm-meta" style="margin:6px 0 0">Thanks! Pay again before then to carry on.</p>
                    @break
                @case('grace')
                    <span class="pill wait">Payment due</span>
                    <div class="plan-state" style="margin-top:10px">Your plan ended on {{ $ends->format('j F') }}</div>
                    <p class="sm-meta" style="margin:6px 0 0">Players can still book until {{ $ends->copy()->addDays((int) config('sportsmate.owners.grace_days'))->format('j F') }}. Send your receipt to stay live.</p>
                    @break
                @default
                    <span class="pill bad">Paused</span>
                    <div class="plan-state" style="margin-top:10px">Hidden from players</div>
                    <p class="sm-meta" style="margin:6px 0 0">Send a payment receipt and we'll switch you back on as soon as it's checked.</p>
            @endswitch
            @if ($pending)<p style="margin:12px 0 0"><span class="pill wait">Receipt being checked</span> <span class="sm-meta">{{ lkr($pending->amount) }} sent {{ $pending->created_at->format('j M') }}</span></p>@endif
        </div>
        <div style="text-align:right">
            <div class="sm-meta">Plan</div>
            <div class="plan-state">{{ lkr($fee) }}<span class="sm-meta" style="font-size:16px;font-weight:400"> / month</span></div>
        </div>
    </section>

    <div class="owner-grid section">
        <section class="sm-card sm-col">
            <h2 class="sm-h2" style="margin:0">Pay by bank transfer</h2>
            <div class="bank">
                @if (array_filter($bank))
                    <div class="sm-kv"><span>Bank</span><b>{{ $bank['bank'] }}{{ $bank['branch'] ? ', '.$bank['branch'] : '' }}</b></div>
                    <div class="sm-kv"><span>Account name</span><b>{{ $bank['account_name'] }}</b></div>
                    <div class="sm-kv"><span>Account number</span><b>{{ $bank['account_number'] }}</b></div>
                @else
                    <p class="sm-meta">Bank details are on their way. We'll email them to you.</p>
                @endif
                <div class="sm-kv"><span>Reference</span><b>{{ $venue->planReference() }}</b></div>
            </div>
            <p class="sm-help" style="margin:0">Write the reference on the transfer so we can match it. Then upload the receipt here.</p>

            <form method="post" action="{{ route('owner.payments.store', $venue) }}" enctype="multipart/form-data" class="sm-col">
                @csrf
                <div class="form-grid">
                    <div class="sm-field"><label for="months">Months</label>
                        <select class="sm-input" id="months" name="months" data-fee="{{ $fee }}">
                            @foreach ([1, 3, 6, 12] as $m)<option value="{{ $m }}" @selected((int) old('months', 1) === $m)>{{ $m }} month{{ $m > 1 ? 's' : '' }} · {{ lkr($fee * $m) }}</option>@endforeach
                        </select></div>
                    <div class="sm-field"><label for="amount">Amount paid (LKR)</label>
                        <input class="sm-input" id="amount" name="amount" type="number" inputmode="numeric" min="1" value="{{ old('amount', $fee) }}" required>
                        @error('amount')<span class="err">{{ $message }}</span>@enderror</div>
                    <div class="sm-field"><label for="paid_on">Date paid</label>
                        <input class="sm-input" id="paid_on" name="paid_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required>
                        @error('paid_on')<span class="err">{{ $message }}</span>@enderror</div>
                    <div class="sm-field"><label for="bank_reference">Bank reference <span class="sm-meta">(optional)</span></label>
                        <input class="sm-input" id="bank_reference" name="bank_reference" value="{{ old('bank_reference') }}" maxlength="80"></div>
                    <div class="sm-field full"><label for="receipt">Receipt</label>
                        <input class="sm-input" id="receipt" name="receipt" type="file" accept="image/*,application/pdf" required>
                        <span class="sm-help">A photo, screenshot or PDF, up to 3 MB.</span>
                        @error('receipt')<span class="err">{{ $message }}</span>@enderror</div>
                </div>
                <button class="sm-btn sm-btn-primary" type="submit">Send receipt</button>
            </form>

            @if ($payments->isNotEmpty())
                <h3 class="sm-h2" style="font-size:17px;margin:8px 0 0">Your payments</h3>
                @foreach ($payments as $p)
                    <div class="sm-kv"><span>{{ $p->paid_on->format('j M Y') }} · {{ $p->months }} month{{ $p->months > 1 ? 's' : '' }}@if($p->status === 'rejected' && $p->admin_note)<br><span class="sm-meta">{{ $p->admin_note }}</span>@endif</span>
                        <b>{{ lkr($p->amount) }} <span class="pill {{ ['approved' => 'ok', 'pending' => 'wait', 'rejected' => 'bad'][$p->status] }}">{{ ['approved' => 'Approved', 'pending' => 'Checking', 'rejected' => 'Not accepted'][$p->status] }}</span></b></div>
                @endforeach
            @endif
        </section>

        <section class="sm-card sm-col">
            <h2 class="sm-h2" style="margin:0">Coming up</h2>
            @forelse ($bookings as $b)
                <div class="sm-kv"><span>{{ $b->date->format('D j M') }} · {{ $b->timeLabel() }}<br><span class="sm-meta">{{ $b->court->name }} · {{ $b->user?->name ?: 'Player' }}</span></span>
                    <b>{{ lkr($b->amount) }}@if($b->status === 'pending_venue') <span class="pill wait">Needs OK</span>@endif</b></div>
            @empty
                <p class="sm-meta">No bookings yet. Share your page with your regulars to get the first ones in.</p>
            @endforelse
            <h3 class="sm-h2" style="font-size:17px;margin:8px 0 0">Courts and prices</h3>
            @foreach ($venue->courts as $c)
                <div class="sm-kv"><span>{{ $c->name }}</span><b>{{ lkr($c->price_per_hour) }} / hr</b></div>
            @endforeach
            <p class="sm-help" style="margin:0">To change courts, prices or hours, email us for now. Owner editing is coming next.</p>
        </section>
    </div>
</div>
@push('scripts')
<script>
(function () { var m = document.getElementById('months'), a = document.getElementById('amount'); if (!m) return;
  m.addEventListener('change', function () { a.value = m.dataset.fee * m.value; }); })();
</script>
@endpush
@endsection
