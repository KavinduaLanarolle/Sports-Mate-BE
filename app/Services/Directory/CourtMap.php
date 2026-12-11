<?php

namespace App\Services\Directory;

use App\Models\Listing;
use App\Models\Venue;
use Illuminate\Support\Collection;

/** Pins for the court map: bookable partner venues plus every other court we know of. */
class CourtMap
{
    /** Map sport keys and their labels, in chip order. */
    public const SPORTS = [
        'badminton' => 'Badminton', 'football' => 'Football & futsal', 'cricket' => 'Cricket',
        'tennis' => 'Tennis', 'basketball' => 'Basketball', 'volleyball' => 'Volleyball',
        'netball' => 'Netball', 'squash' => 'Squash', 'table-tennis' => 'Table tennis',
        'swimming' => 'Swimming', 'rugby' => 'Rugby', 'hockey' => 'Hockey', 'multi' => 'Multi-sport',
    ];

    /** Booking sport slugs that map to a different map key. */
    private const FROM_BOOKING = ['futsal' => 'football', 'cricket-nets' => 'cricket', 'table-tennis' => 'table-tennis'];

    public static function key(string $bookingSlug): string
    {
        return self::FROM_BOOKING[$bookingSlug] ?? $bookingSlug;
    }

    /** @return Collection<int, array> */
    public function pins(?string $sport = null, ?string $q = null): Collection
    {
        $q = $q !== null ? trim($q) : null;
        $match = fn (array $p) => (! $sport || in_array($sport, $p['sports'], true))
            && (! $q || str_contains(mb_strtolower($p['name'].' '.$p['area']), mb_strtolower($q)));

        $partners = Venue::active()->whereNotNull('lat')->whereNotNull('lng')->with('courts.sport')->get()
            ->map(function (Venue $v) {
                $courts = $v->courts->where('is_active', true);

                return [
                    'kind' => 'partner',
                    'id' => 'v'.$v->id,
                    'name' => $v->name,
                    'area' => $v->area,
                    'lat' => $v->lat,
                    'lng' => $v->lng,
                    'sports' => $courts->map(fn ($c) => $c->sport ? self::key($c->sport->slug) : null)->filter()->unique()->values()->all(),
                    'price_from' => $courts->min('price_per_hour'),
                    'phone' => $v->phone,
                    'website' => null,
                    'slug' => $v->slug,
                    'booking_sports' => $courts->map(fn ($c) => $c->sport?->slug)->filter()->unique()->values()->all(),
                    'url' => route('venue', $v),
                ];
            });

        $listings = Listing::visible()->whereNull('venue_id')->get()
            ->map(fn (Listing $l) => [
                'kind' => 'listing',
                'id' => 'l'.$l->id,
                'name' => $l->name,
                'area' => $l->area,
                'lat' => $l->lat,
                'lng' => $l->lng,
                'sports' => $l->sports ?? [],
                'price_from' => null,
                'phone' => $l->phone,
                'website' => $l->website,
                'slug' => null,
                'booking_sports' => [],
                'url' => null,
                'claim_url' => route('owners', ['listing' => $l->id]),
                'source' => $l->source,
            ]);

        return $partners->concat($listings)->filter($match)->values();
    }
}
