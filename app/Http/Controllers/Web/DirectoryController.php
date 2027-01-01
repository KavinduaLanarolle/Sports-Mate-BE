<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Venue;
use App\Models\VenueClaim;
use App\Services\Directory\CourtMap;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    /** Landing page: Apple-style scroll story with a live map preview. */
    public function landing(CourtMap $map)
    {
        $pins = $map->pins();

        return view('web.landing', [
            'courtCount' => $pins->count(),
            'partnerCount' => $pins->where('kind', 'partner')->count(),
            'areas' => $pins->pluck('area')->filter()->unique()->count(),
            'featured' => Venue::active()->with('courts.sport')->orderBy('name')->take(3)->get(),
        ]);
    }

    /** Every court in Sri Lanka on one map. */
    public function map(Request $request, CourtMap $map)
    {
        $sport = array_key_exists((string) $request->query('sport'), CourtMap::SPORTS) ? $request->query('sport') : null;
        $q = trim((string) $request->query('q')) ?: null;

        return view('web.map', [
            'pins' => $map->pins($sport, $q),
            'sports' => CourtMap::SPORTS,
            'sport' => $sport,
            'q' => $q,
        ]);
    }

    /** For court owners: claim a listing or add a new court. */
    public function owners(Request $request)
    {
        $listing = $request->integer('listing') ? Listing::visible()->whereNull('venue_id')->find($request->integer('listing')) : null;

        return view('web.owners', ['listing' => $listing, 'sports' => CourtMap::SPORTS]);
    }

    public function storeClaim(Request $request)
    {
        $data = $request->validate(self::claimRules());
        VenueClaim::create($data);

        return redirect()->route('owners')->with('status', 'Thanks! We got your details and will call you within two working days.');
    }

    public static function claimRules(): array
    {
        return [
            'listing_id' => 'nullable|exists:listings,id',
            'venue_name' => 'required|string|max:120',
            'area' => 'nullable|string|max:80',
            'sports' => 'nullable|string|max:160',
            'owner_name' => 'required|string|max:80',
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'email' => 'nullable|email|max:120',
            'message' => 'nullable|string|max:1000',
        ];
    }
}
