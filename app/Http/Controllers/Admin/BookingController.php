<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $service) {}

    public function index(Request $request)
    {
        $f = $request->only(['status', 'venue', 'from', 'to', 'q']);

        $bookings = Booking::query()
            ->with('court.venue', 'court.sport', 'user')
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when(! ($f['status'] ?? null), fn ($q) => $q->where('status', '!=', Booking::PENDING_PAYMENT))
            ->when($f['venue'] ?? null, fn ($q, $v) => $q->whereHas('court.venue', fn ($w) => $w->where('slug', $v)))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('reference', 'like', "%$t%")
                ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%$t%")->orWhere('name', 'like', "%$t%"))))
            ->orderByDesc('date')->orderByDesc('start_hour')
            ->paginate(30)->withQueryString();

        return view('admin.bookings.index', ['bookings' => $bookings, 'venues' => Venue::orderBy('name')->get(), 'f' => $f]);
    }

    public function show(Booking $booking)
    {
        $booking->load('court.venue', 'court.sport', 'user', 'payments');

        return view('admin.bookings.show', ['b' => $booking]);
    }

    public function approve(Booking $booking)
    {
        $this->service->approve($booking);

        return back()->with('status', "{$booking->reference} confirmed.");
    }

    public function cancel(Request $request, Booking $booking)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:200']);
        $refund = $this->service->cancel($booking, 'venue', $data['reason'] ?? null);

        return back()->with('status', "{$booking->reference} cancelled. ".lkr($refund).' refunded to the player\'s wallet.');
    }
}
