<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VenueController extends Controller
{
    public function index()
    {
        return view('admin.venues.index', ['venues' => Venue::withCount('courts')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.venues.form', ['venue' => new Venue(['opens_at' => 6, 'closes_at' => 22, 'free_cancel_hours' => 4, 'approval_reply_minutes' => 60, 'is_active' => true]), 'sports' => Sport::orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $venue = Venue::create($data);

        return redirect()->route('admin.venues.edit', $venue)->with('status', 'Venue added. Now add its courts.');
    }

    public function edit(Venue $venue)
    {
        $venue->load('courts.sport');

        return view('admin.venues.form', ['venue' => $venue, 'sports' => Sport::orderBy('sort')->get()]);
    }

    public function update(Request $request, Venue $venue)
    {
        $venue->update($this->validated($request, $venue));

        return back()->with('status', 'Saved.');
    }

    public function destroy(Venue $venue)
    {
        if ($venue->courts()->whereHas('bookings')->exists()) {
            $venue->update(['is_active' => false]);

            return redirect()->route('admin.venues.index')->with('status', "{$venue->name} has bookings, so it was hidden instead of deleted.");
        }
        $venue->delete();

        return redirect()->route('admin.venues.index')->with('status', 'Venue deleted.');
    }

    public function storeCourt(Request $request, Venue $venue)
    {
        $venue->courts()->create($this->courtData($request));

        return back()->with('status', 'Court added.');
    }

    public function updateCourt(Request $request, Venue $venue, Court $court)
    {
        abort_unless($court->venue_id === $venue->id, 404);
        $court->update($this->courtData($request));

        return back()->with('status', 'Court saved.');
    }

    public function destroyCourt(Venue $venue, Court $court)
    {
        abort_unless($court->venue_id === $venue->id, 404);
        if ($court->bookings()->exists()) {
            $court->update(['is_active' => false]);

            return back()->with('status', 'Court has bookings, so it was turned off instead of deleted.');
        }
        $court->delete();

        return back()->with('status', 'Court deleted.');
    }

    private function validated(Request $request, ?Venue $venue = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('venues', 'name')->ignore($venue?->id)],
            'area' => 'required|string|max:80',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:2000',
            'photo_url' => 'nullable|url|max:500',
            'opens_at' => 'required|integer|between:0,23',
            'closes_at' => 'required|integer|between:1,24|gt:opens_at',
            'free_cancel_hours' => 'required|integer|between:0,72',
            'approval_reply_minutes' => 'required|integer|between:5,1440',
        ]);
        $data['requires_approval'] = $request->boolean('requires_approval');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function courtData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'sport_id' => 'required|exists:sports,id',
            'price_per_hour' => 'required|integer|min:0|max:1000000',
            'peak_price_per_hour' => 'nullable|integer|min:0|max:1000000',
            'peak_from' => 'nullable|integer|between:0,23|required_with:peak_price_per_hour',
        ]);
        $data['indoor'] = $request->boolean('indoor');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; Venue::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
