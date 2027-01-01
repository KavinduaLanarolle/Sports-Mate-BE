<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Venue;
use App\Services\Directory\OsmCourtImporter;
use Illuminate\Http\Request;

/** The court map directory: courts imported from OpenStreetMap, hide or link them to a partner venue. */
class ListingController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $listings = Listing::with('venue')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('area', 'like', "%$q%")))
            ->orderBy('is_hidden')->orderBy('name')
            ->paginate(50)->withQueryString();

        return view('admin.listings.index', [
            'listings' => $listings, 'q' => $q,
            'total' => Listing::count(), 'hidden' => Listing::where('is_hidden', true)->count(),
            'linked' => Listing::whereNotNull('venue_id')->count(),
            'venues' => Venue::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function import(OsmCourtImporter $importer)
    {
        @set_time_limit(300);
        try {
            [$created, $updated, $skipped] = $importer->run();
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['import' => 'Could not reach OpenStreetMap right now. Try again in a few minutes.']);
        }

        return back()->with('status', "OpenStreetMap import: {$created} added, {$updated} updated, {$skipped} skipped.");
    }

    public function update(Request $request, Listing $listing)
    {
        $data = $request->validate(['is_hidden' => 'nullable|boolean', 'venue_id' => 'nullable|exists:venues,id']);
        $listing->update([
            'is_hidden' => (bool) ($data['is_hidden'] ?? false),
            'venue_id' => $data['venue_id'] ?? null,
        ]);

        return back()->with('status', "Saved {$listing->name}.");
    }
}
