<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly BookingService $bookings,
    ) {}

    private function context(Request $request): array
    {
        $sports = Sport::orderBy('sort')->get();
        $sport = $sports->firstWhere('slug', $request->query('sport')) ?? $sports->first();
        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('date'))->startOfDay();
        } catch (\Throwable) {
            $date = today();
        }
        if ($date->lt(today()) || $date->gt(today()->addDays(60))) {
            $date = today();
        }

        return [$sports, $sport, $date];
    }

    /** Step 1: results first. */
    public function book(Request $request)
    {
        [$sports, $sport, $date] = $this->context($request);
        $q = trim((string) $request->query('q'));

        $venues = Venue::active()
            ->with('courts.sport')
            ->when($sport, fn ($qb) => $qb->whereHas('courts', fn ($c) => $c->where('sport_id', $sport->id)->where('is_active', true)))
            ->when($q !== '', fn ($qb) => $qb->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('area', 'like', "%$q%")))
            ->orderBy('name')
            ->get()
            ->map(fn (Venue $v) => [
                'venue' => $v,
                'next' => $this->availability->nextOpen($v, $date, $sport?->id),
                'price_from' => $v->courts->where('is_active', true)->when($sport, fn ($c) => $c->where('sport_id', $sport->id))->min('price_per_hour'),
            ])
            ->sortByDesc(fn ($r) => count($r['next']) > 0)
            ->values();

        return view('web.book', compact('sports', 'sport', 'date', 'venues', 'q'));
    }

    /** Step 2: pick your time. */
    public function venue(Request $request, Venue $venue)
    {
        abort_unless($venue->is_active, 404);
        [$sports, $sport, $date] = $this->context($request);
        $venue->load('courts.sport');
        $venueSports = $sports->whereIn('id', $venue->courts->where('is_active', true)->pluck('sport_id'))->values();
        if (! $venueSports->contains('id', $sport?->id)) {
            $sport = $venueSports->first();
        }
        $slots = $this->availability->forVenue($venue, $date, $sport?->id);
        $courts = $venue->courts->where('is_active', true)->where('sport_id', $sport?->id)->values();

        return view('web.venue', [
            'venue' => $venue, 'sport' => $sport, 'sports' => $venueSports, 'date' => $date,
            'slots' => $slots, 'courts' => $courts,
            'start' => $request->integer('start') ?: null,
            'court' => $request->integer('court') ?: null,
        ]);
    }

    /** Step 3: review & pay. */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'venue' => 'required|exists:venues,slug',
            'sport' => 'required|exists:sports,slug',
            'date' => 'required|date_format:Y-m-d',
            'start' => 'required|integer|min:0|max:23',
            'end' => 'required|integer|min:1|max:24',
            'court' => 'nullable|integer',
            'repeat' => 'nullable|boolean',
        ]);
        $venue = Venue::where('slug', $data['venue'])->firstOrFail();
        $sport = Sport::where('slug', $data['sport'])->firstOrFail();
        $date = Carbon::parse($data['date']);

        try {
            $quote = $this->bookings->quote($venue, $sport->id, $date, (int) $data['start'], (int) $data['end'], $data['court'] ?? null, (bool) ($data['repeat'] ?? false));
        } catch (ValidationException $e) {
            return redirect()->route('venue', ['venue' => $venue, 'sport' => $sport->slug, 'date' => $date->toDateString()])
                ->withErrors($e->errors());
        }

        return view('web.checkout', compact('venue', 'sport', 'date', 'quote', 'data'));
    }

    public function place(Request $request)
    {
        $data = $request->validate([
            'venue' => 'required|exists:venues,slug',
            'sport' => 'required|exists:sports,slug',
            'date' => 'required|date_format:Y-m-d',
            'start' => 'required|integer|min:0|max:23',
            'end' => 'required|integer|min:1|max:24',
            'court' => 'nullable|integer',
            'repeat' => 'nullable|boolean',
            'use_wallet' => 'nullable|boolean',
        ]);
        $venue = Venue::where('slug', $data['venue'])->firstOrFail();
        $sport = Sport::where('slug', $data['sport'])->firstOrFail();

        try {
            $r = $this->bookings->place(
                $request->user(), $venue, $sport->id, Carbon::parse($data['date']),
                (int) $data['start'], (int) $data['end'], $data['court'] ?? null,
                (bool) ($data['repeat'] ?? false), (bool) ($data['use_wallet'] ?? false),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return $r['payment']
            ? redirect()->route('payments.start', $r['payment']->order_id)
            : redirect()->route('games.show', $r['booking'])->with('status', "You're booked.");
    }
}
