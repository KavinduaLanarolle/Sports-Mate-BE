<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $live = fn () => Booking::whereIn('status', [Booking::CONFIRMED, Booking::PENDING_VENUE]);

        return view('admin.dashboard', [
            'stats' => [
                'Games today' => $live()->whereDate('date', today())->count(),
                'Revenue today' => lkr((int) $live()->whereDate('date', today())->sum('amount')),
                'Revenue this month' => lkr((int) $live()->whereBetween('date', [today()->startOfMonth(), today()->endOfMonth()])->sum('amount')),
                'Waiting for you' => Booking::where('status', Booking::PENDING_VENUE)->count(),
                'Venues · courts' => Venue::count().' · '.Court::count(),
                'Players' => User::where('is_admin', false)->count(),
            ],
            'waiting' => Booking::where('status', Booking::PENDING_VENUE)->with('court.venue', 'user')->orderBy('date')->orderBy('start_hour')->limit(10)->get(),
            'today' => $live()->whereDate('date', today())->with('court.venue', 'court.sport', 'user')->orderBy('start_hour')->get(),
        ]);
    }
}
