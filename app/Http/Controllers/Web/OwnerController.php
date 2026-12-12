<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\PlanPayment;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Owners register their venue themselves, get a free trial, then pay by bank transfer. */
class OwnerController extends Controller
{
    public function join(Request $request)
    {
        if ($request->user()->venues()->exists() && ! $request->boolean('another')) {
            return redirect()->route('owner.dashboard');
        }
        $listing = $request->integer('listing') ? Listing::whereNull('venue_id')->find($request->integer('listing')) : null;

        return view('web.owner-join', [
            'listing' => $listing,
            'sports' => Sport::orderBy('sort')->get(),
            'trialDays' => config('sportsmate.owners.trial_days'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'venue_name' => 'required|string|max:120',
            'area' => 'required|string|max:80',
            'address' => 'nullable|string|max:200',
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'lat' => 'nullable|numeric|between:5.5,10.2',
            'lng' => 'nullable|numeric|between:79.4,82.2',
            'opens_at' => 'required|integer|between:0,23',
            'closes_at' => 'required|integer|between:1,24|gt:opens_at',
            'listing_id' => 'nullable|integer|exists:listings,id',
            'courts' => 'required|array',
            'courts.*.count' => 'nullable|integer|between:0,30',
            'courts.*.price' => 'nullable|integer|between:100,100000',
        ], ['closes_at.gt' => 'Closing time must be after opening time.', 'phone.regex' => 'Enter a valid phone number, or leave it empty.']);

        $sports = Sport::whereIn('id', array_keys($data['courts']))->get()->keyBy('id');
        $chosen = collect($data['courts'])->filter(fn ($c, $id) => ($c['count'] ?? 0) > 0 && $sports->has($id));
        if ($chosen->isEmpty()) {
            return back()->withInput()->withErrors(['courts' => 'Add at least one court: how many, and the price per hour.']);
        }
        foreach ($chosen as $id => $c) {
            if (empty($c['price'])) {
                return back()->withInput()->withErrors(['courts' => "Add the price per hour for {$sports[$id]->name}."]);
            }
        }

        $listing = isset($data['listing_id']) ? Listing::whereNull('venue_id')->find($data['listing_id']) : null;

        $venue = DB::transaction(function () use ($request, $data, $chosen, $sports, $listing) {
            $slug = str($data['venue_name'].' '.$data['area'])->slug()->limit(60, '')->toString();
            $base = $slug;
            for ($i = 2; Venue::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $venue = Venue::create([
                'owner_id' => $request->user()->id,
                'name' => $data['venue_name'],
                'slug' => $slug,
                'area' => $data['area'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? $listing?->phone,
                'lat' => $data['lat'] ?? $listing?->lat,
                'lng' => $data['lng'] ?? $listing?->lng,
                'opens_at' => $data['opens_at'],
                'closes_at' => $data['closes_at'],
                'trial_ends_at' => now()->addDays((int) config('sportsmate.owners.trial_days'))->endOfDay(),
                'is_active' => true,
            ]);
            foreach ($chosen as $id => $c) {
                for ($n = 1; $n <= $c['count']; $n++) {
                    $venue->courts()->create([
                        'sport_id' => $id,
                        'name' => $c['count'] > 1 ? "{$sports[$id]->name} {$n}" : $sports[$id]->name,
                        'price_per_hour' => $c['price'],
                    ]);
                }
            }
            $listing?->update(['venue_id' => $venue->id]);

            return $venue;
        });

        if (! $request->user()->name) {
            $request->user()->update(['name' => $data['venue_name']]);
        }

        return redirect()->route('owner.dashboard')->with('status', "You're live. {$venue->name} can take bookings now, free for ".config('sportsmate.owners.trial_days').' days.');
    }

    public function dashboard(Request $request)
    {
        $venues = $request->user()->venues()->with('courts.sport')->get();
        if ($venues->isEmpty()) {
            return redirect()->route('owner.join');
        }
        $venue = $venues->firstWhere('id', $request->integer('venue')) ?? $venues->first();

        return view('web.owner-dashboard', [
            'venue' => $venue,
            'venues' => $venues,
            'bookings' => Booking::whereIn('court_id', $venue->courts->pluck('id'))
                ->whereIn('status', [Booking::CONFIRMED, Booking::PENDING_VENUE])
                ->whereDate('date', '>=', today())->with('court.sport', 'user')
                ->orderBy('date')->orderBy('start_hour')->limit(30)->get(),
            'payments' => $venue->planPayments()->latest()->get(),
            'fee' => (int) config('sportsmate.owners.monthly_fee'),
            'bank' => config('sportsmate.owners.bank'),
        ]);
    }

    public function storePayment(Request $request, Venue $venue)
    {
        abort_unless($venue->owner_id === $request->user()->id, 404);
        $data = $request->validate([
            'months' => 'required|integer|in:1,3,6,12',
            'amount' => 'required|integer|min:1|max:10000000',
            'paid_on' => 'required|date|before_or_equal:today|after:-90 days',
            'bank_reference' => 'nullable|string|max:80',
            'receipt' => 'required|file|max:3072|mimes:jpg,jpeg,png,webp,heic,pdf',
        ], ['receipt.max' => 'The receipt must be under 3 MB. A phone photo or screenshot is fine.', 'receipt.mimes' => 'Upload a photo (JPG, PNG) or a PDF of the receipt.']);

        $file = $request->file('receipt');
        $venue->planPayments()->create([
            'user_id' => $request->user()->id,
            'amount' => $data['amount'],
            'months' => $data['months'],
            'paid_on' => $data['paid_on'],
            'bank_reference' => $data['bank_reference'] ?? null,
            'receipt_name' => mb_substr($file->getClientOriginalName(), 0, 160),
            'receipt_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'receipt_data' => base64_encode((string) file_get_contents($file->getRealPath())),
        ]);

        return redirect()->route('owner.dashboard', ['venue' => $venue->id])->with('status', 'Receipt sent. We usually check it within one working day.');
    }
}
