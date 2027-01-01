<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\AvailabilityService;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CatalogController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function sports()
    {
        return ['data' => Sport::orderBy('sort')->get(['id', 'name', 'slug'])];
    }

    /** Results first: venues for a sport and date, nearest first, with next open times. */
    public function venues(Request $request)
    {
        $data = $request->validate([
            'sport' => 'nullable|exists:sports,slug',
            'date' => 'nullable|date_format:Y-m-d',
            'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric',
            'q' => 'nullable|string|max:80',
        ]);
        $date = Carbon::parse($data['date'] ?? today());
        $sport = isset($data['sport']) ? Sport::where('slug', $data['sport'])->first() : null;
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        $venues = Venue::active()
            ->with(['courts.sport'])
            ->when($sport, fn ($q) => $q->whereHas('courts', fn ($c) => $c->where('sport_id', $sport->id)->where('is_active', true)))
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('area', 'like', "%$term%")))
            ->get()
            ->map(fn (Venue $v) => Present::venue($v, $lat, $lng, [
                'next_open' => $this->availability->nextOpen($v, $date, $sport?->id),
            ]))
            ->sortBy(fn ($v) => [$v['distance_km'] ?? 999, $v['name']])
            ->values();

        return ['data' => $venues, 'date' => $date->toDateString()];
    }

    public function venue(Request $request, Venue $venue)
    {
        abort_unless($venue->isLive(), 404);
        $venue->load('courts.sport');

        return ['data' => Present::venue($venue, $request->float('lat') ?: null, $request->float('lng') ?: null)];
    }

    public function availability(Request $request, Venue $venue)
    {
        abort_unless($venue->isLive(), 404);
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d', 'sport' => 'nullable|exists:sports,slug']);
        $date = Carbon::parse($data['date'] ?? today());
        $sport = isset($data['sport']) ? Sport::where('slug', $data['sport'])->first() : null;

        return ['data' => $this->availability->forVenue($venue, $date, $sport?->id), 'date' => $date->toDateString()];
    }

    /** Seven days of open times for one venue, for the week view on the home map. */
    public function week(Request $request, Venue $venue)
    {
        abort_unless($venue->isLive(), 404);
        $data = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'sport' => 'nullable|exists:sports,slug']);
        $from = Carbon::parse($data['from'] ?? today())->max(today());
        $venue->load('courts.sport');
        $courts = $venue->courts->where('is_active', true)->values();
        $sports = $courts->pluck('sport')->filter()->unique('id')->sortBy('sort')->values();
        $sport = isset($data['sport']) ? $sports->firstWhere('slug', $data['sport']) : null;
        $sport ??= $sports->first();

        return [
            'venue' => ['slug' => $venue->slug, 'name' => $venue->name, 'area' => $venue->area, 'free_cancel_hours' => $venue->free_cancel_hours, 'requires_approval' => $venue->requires_approval],
            'sports' => $sports->map(fn ($s) => ['slug' => $s->slug, 'name' => $s->name])->values(),
            'sport' => $sport?->slug,
            'courts' => $courts->where('sport_id', $sport?->id)->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'indoor' => $c->indoor])->values(),
            'days' => collect(range(0, 6))->map(function ($i) use ($from, $venue, $sport) {
                $date = $from->copy()->addDays($i);

                return ['date' => $date->toDateString(), 'slots' => collect($this->availability->forVenue($venue, $date, $sport?->id))
                    ->map(fn ($s) => ['hour' => $s['hour'], 'state' => $s['state'], 'price' => $s['price'], 'free' => $s['free_court_ids']])->values()];
            }),
        ];
    }
}
