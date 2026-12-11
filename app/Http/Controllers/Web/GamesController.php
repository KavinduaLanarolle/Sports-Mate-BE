<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GamesController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'past' ? 'past' : 'upcoming';
        $all = $request->user()->bookings()->visible()->with('court.venue', 'court.sport')
            ->orderBy('date')->orderBy('start_hour')->get();
        $games = $all->filter(fn (Booking $b) => $tab === 'past'
            ? ($b->isPast() || $b->status === Booking::CANCELLED)
            : (! $b->isPast() && $b->status !== Booking::CANCELLED));

        return view('web.games', ['games' => $tab === 'past' ? $games->reverse() : $games, 'tab' => $tab]);
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        $booking->load('court.venue', 'court.sport');

        return view('web.ticket', ['b' => $booking]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $service)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        try {
            $refund = $service->cancel($booking, 'user');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('games.show', $booking)
            ->with('status', $refund > 0 ? 'Cancelled. '.lkr($refund).' is back in your Sports Mate Wallet.' : 'Cancelled.');
    }

    public function account(Request $request)
    {
        return view('web.account', [
            'user' => $request->user(),
            'tx' => $request->user()->walletTransactions()->latest()->limit(30)->get(),
        ]);
    }

    public function updateAccount(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'email' => 'nullable|email|max:120|unique:users,email,'.$request->user()->id]);
        $request->user()->update($data);

        return back()->with('status', 'Saved.');
    }
}
