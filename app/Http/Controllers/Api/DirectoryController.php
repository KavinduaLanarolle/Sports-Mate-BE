<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\DirectoryController as WebDirectory;
use App\Models\VenueClaim;
use App\Services\Directory\CourtMap;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    /** All courts for the map: partner venues (bookable) and listed courts (not yet on Sports Mate). */
    public function map(Request $request, CourtMap $map)
    {
        $data = $request->validate([
            'sport' => 'nullable|in:'.implode(',', array_keys(CourtMap::SPORTS)),
            'q' => 'nullable|string|max:80',
        ]);

        return [
            'data' => $map->pins($data['sport'] ?? null, $data['q'] ?? null),
            'sports' => collect(CourtMap::SPORTS)->map(fn ($name, $key) => ['key' => $key, 'name' => $name])->values(),
            'tiles' => config('services.map.tiles'),
            'attribution' => 'Map data © OpenStreetMap contributors',
        ];
    }

    public function claim(Request $request)
    {
        $claim = VenueClaim::create($request->validate(WebDirectory::claimRules()));

        return response()->json(['data' => ['id' => $claim->id, 'status' => $claim->status]], 201);
    }
}
