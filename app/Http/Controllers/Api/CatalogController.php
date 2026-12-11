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
        abort_unless($venue->is_active, 404);
        $venue->load('courts.sport');

        return ['data' => Present::venue($venue, $request->float('lat') ?: null, $request->float('lng') ?: null)];
    }

    public function availability(Request $request, Venue $venue)
    {
        abort_unless($venue->is_active, 404);
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d', 'sport' => 'nullable|exists:sports,slug']);
        $date = Carbon::parse($data['date'] ?? today());
        $sport = isset($data['sport']) ? Sport::where('slug', $data['sport'])->first() : null;

        return ['data' => $this->availability->forVenue($venue, $date, $sport?->id), 'date' => $date->toDateString()];
    }
}
