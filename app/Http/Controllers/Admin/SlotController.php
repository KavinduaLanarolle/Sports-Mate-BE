<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SlotBlock;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Day schedule per venue: courts × hours, with bookings and blocks. */
class SlotController extends Controller
{
    public function index(Request $request)
    {
        $venues = Venue::orderBy('name')->get();
        $venue = $venues->firstWhere('slug', $request->query('venue')) ?? $venues->first();
        $date = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('date'))->startOfDay(), today(), false);

        $grid = [];
        $blocks = collect();
        if ($venue) {
            $courts = $venue->courts()->with('sport')->orderBy('name')->get();
            $bookings = Booking::occupying()->whereIn('court_id', $courts->pluck('id'))->whereDate('date', $date)->with('user')->get();
            $blocks = SlotBlock::where('venue_id', $venue->id)->whereDate('date', $date)->with('court')->get();
            foreach ($courts as $c) {
                $row = ['court' => $c, 'cells' => []];
                for ($h = $venue->opens_at; $h < $venue->closes_at; $h++) {
                    $b = $bookings->first(fn ($b) => $b->court_id === $c->id && $h >= $b->start_hour && $h < $b->end_hour);
                    $blk = $blocks->first(fn ($x) => (! $x->court_id || $x->court_id === $c->id) && $h >= $x->start_hour && $h < $x->end_hour);
                    $row['cells'][$h] = $b ? ['type' => 'booking', 'b' => $b, 'first' => $b->start_hour === $h] : ($blk ? ['type' => 'block', 'x' => $blk] : ['type' => 'free']);
                }
                $grid[] = $row;
            }
        }

        return view('admin.slots.index', compact('venues', 'venue', 'date', 'grid', 'blocks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'venue_id' => 'required|exists:venues,id',
            'court_id' => 'nullable|exists:courts,id',
            'date' => 'required|date_format:Y-m-d',
            'start_hour' => 'required|integer|between:0,23',
            'end_hour' => 'required|integer|between:1,24|gt:start_hour',
            'reason' => 'nullable|string|max:120',
        ]);
        $data['court_id'] ??= null;
        $venue = Venue::findOrFail($data['venue_id']);
        abort_if($data['court_id'] && ! $venue->courts()->whereKey($data['court_id'])->exists(), 422);

        $clash = Booking::occupying()
            ->whereIn('court_id', $data['court_id'] ? [$data['court_id']] : $venue->courts()->pluck('id'))
            ->whereDate('date', $data['date'])
            ->where('start_hour', '<', $data['end_hour'])->where('end_hour', '>', $data['start_hour'])
            ->count();

        SlotBlock::create($data);

        return redirect()->route('admin.slots', ['venue' => $venue->slug, 'date' => $data['date']])
            ->with('status', $clash ? "Blocked. {$clash} existing booking(s) overlap; cancel them from Bookings if needed." : 'Blocked.');
    }

    public function destroy(SlotBlock $block)
    {
        $block->delete();

        return back()->with('status', 'Block removed.');
    }
}
