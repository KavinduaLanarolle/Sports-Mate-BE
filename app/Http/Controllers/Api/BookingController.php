<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\BookingService;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    private function parse(Request $request): array
    {
        $data = $request->validate([
            'venue' => 'required|exists:venues,slug',
            'sport' => 'required|exists:sports,slug',
            'date' => 'required|date_format:Y-m-d',
            'start_hour' => 'required|integer|min:0|max:23',
            'end_hour' => 'required|integer|min:1|max:24',
            'court_id' => 'nullable|integer',
            'repeats_weekly' => 'boolean',
            'use_wallet' => 'boolean',
        ]);

        return [
            Venue::where('slug', $data['venue'])->where('is_active', true)->firstOrFail(),
            Sport::where('slug', $data['sport'])->firstOrFail()->id,
            Carbon::parse($data['date']),
            (int) $data['start_hour'],
            (int) $data['end_hour'],
            $data['court_id'] ?? null,
            (bool) ($data['repeats_weekly'] ?? false),
            (bool) ($data['use_wallet'] ?? true),
        ];
    }

    public function quote(Request $request)
    {
        [$venue, $sport, $date, $start, $end, $court, $repeat] = $this->parse($request);
        $q = $this->bookings->quote($venue, $sport, $date, $start, $end, $court, $repeat);

        return ['data' => [
            'court' => Present::court($q['court']->load('sport')),
            'dates' => array_map(fn ($d) => $d->toDateString(), $q['dates']),
            'skipped' => array_map(fn ($d) => $d->toDateString(), $q['skipped']),
            'per_game' => $q['per_game'],
            'total' => $q['total'],
            'time_label' => format_hour($start).' – '.format_hour($end),
            'free_cancel_label' => 'Free cancel until '.$date->copy()->setTime($start, 0)->subHours($venue->free_cancel_hours)->format('D g:i A'),
        ]];
    }

    public function store(Request $request)
    {
        [$venue, $sport, $date, $start, $end, $court, $repeat, $useWallet] = $this->parse($request);
        $r = $this->bookings->place($request->user(), $venue, $sport, $date, $start, $end, $court, $repeat, $useWallet);

        return response()->json([
            'data' => Present::booking($r['booking']),
            'payment' => $r['payment'] ? [
                'order_id' => $r['payment']->order_id,
                'amount' => $r['payment']->amount,
                'checkout_url' => route('payments.start', $r['payment']->order_id),
                'expires_at' => $r['booking']->hold_expires_at?->toIso8601String(),
            ] : null,
        ], 201);
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'upcoming');
        $all = $request->user()->bookings()->visible()->with('court.venue', 'court.sport')
            ->orderBy('date')->orderBy('start_hour')->get();

        $list = $all->filter(fn (Booking $b) => $tab === 'past'
            ? ($b->isPast() || $b->status === Booking::CANCELLED)
            : (! $b->isPast() && $b->status !== Booking::CANCELLED));

        if ($tab === 'past') {
            $list = $list->reverse();
        }

        return ['data' => $list->values()->map(fn ($b) => Present::booking($b))];
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return ['data' => Present::booking($booking)];
    }

    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        $refund = $this->bookings->cancel($booking, 'user', $request->input('reason'));

        return ['data' => Present::booking($booking->fresh()), 'refund' => $refund, 'wallet_balance' => $request->user()->fresh()->wallet_balance];
    }
}
