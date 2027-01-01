@extends('admin.layout')
@section('title', 'Owner plans')
@section('content')
<div class="head"><h1 class="h1">Owner plans</h1></div>
<p class="sm-meta">Owners pay by bank transfer and upload the receipt. Check it against the bank statement (reference SM00012 etc.), then approve to extend their plan. Venues hide from players {{ config('sportsmate.owners.grace_days') }} days after their plan ends.</p>
<section class="panel"><h2 class="sm-h2">Receipts</h2><div class="tbl-wrap"><table>
    <tr><th>Sent</th><th>Venue</th><th>Paid</th><th>Receipt</th><th>Status</th><th></th></tr>
    @forelse ($payments as $p)
    <tr>
        <td>{{ $p->created_at->format('j M, g:i a') }}</td>
        <td><b>{{ $p->venue->name }}</b><br><span class="sm-meta">{{ $p->venue->planReference() }} · {{ $p->venue->owner?->email }}</span></td>
        <td>{{ lkr($p->amount) }} for {{ $p->months }} mo<br><span class="sm-meta">on {{ $p->paid_on->format('j M') }}@if($p->bank_reference) · ref {{ $p->bank_reference }}@endif</span></td>
        <td><a href="{{ route('admin.plans.receipt', $p) }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($p->receipt_name, 28) }}</a></td>
        <td>{{ ucfirst($p->status) }}@if($p->admin_note)<br><span class="sm-meta">{{ $p->admin_note }}</span>@endif</td>
        <td class="num">
            @if ($p->status === 'pending')
                <form method="post" action="{{ route('admin.plans.update', $p) }}" style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">@csrf @method('put')
                    <input class="sm-input" name="admin_note" placeholder="Note if rejecting" maxlength="300" style="max-width:180px">
                    <button class="sm-btn sm-btn-soft" name="action" value="reject" type="submit">Reject</button>
                    <button class="sm-btn sm-btn-primary" name="action" value="approve" type="submit">Approve</button>
                </form>
            @endif
        </td>
    </tr>
    @empty
    <tr><td colspan="6" class="sm-meta">No receipts yet.</td></tr>
    @endforelse
</table></div></section>
@include('admin.partials.pager', ['p' => $payments])

<section class="panel"><h2 class="sm-h2">Owner venues</h2><div class="tbl-wrap"><table>
    <tr><th>Venue</th><th>Owner</th><th>Joined</th><th>Plan</th><th>Ends</th></tr>
    @forelse ($owned as $v)
    <tr>
        <td><b>{{ $v->name }}</b><br><span class="sm-meta">{{ $v->area }} · {{ $v->planReference() }}</span></td>
        <td>{{ $v->owner?->email }}</td>
        <td>{{ $v->created_at->format('j M Y') }}</td>
        <td>{{ ['trial' => 'Free trial', 'paid' => 'Paid', 'grace' => 'Payment due', 'expired' => 'Paused'][$v->planState()] }}</td>
        <td>{{ $v->planEndsAt()->format('j M Y') }}</td>
    </tr>
    @empty
    <tr><td colspan="5" class="sm-meta">No owner-registered venues yet.</td></tr>
    @endforelse
</table></div></section>
@endsection
