<?php

namespace App\Services\Directory;

use App\Models\Listing;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Builds the court map from OpenStreetMap (© OpenStreetMap contributors, ODbL).
 * Pulls named sports centres, halls, stadiums and pitches in Sri Lanka from the Overpass API
 * and upserts them as Listings keyed by their OSM id.
 */
class OsmCourtImporter
{
    /** OSM sport=* values we show, mapped to the map's sport keys. */
    public const SPORTS = [
        'badminton' => 'badminton',
        'soccer' => 'football', 'futsal' => 'football', 'football' => 'football',
        'cricket' => 'cricket', 'cricket_nets' => 'cricket',
        'tennis' => 'tennis',
        'basketball' => 'basketball',
        'volleyball' => 'volleyball', 'beachvolleyball' => 'volleyball',
        'netball' => 'netball',
        'squash' => 'squash',
        'table_tennis' => 'table-tennis',
        'swimming' => 'swimming',
        'rugby_union' => 'rugby', 'rugby' => 'rugby', 'rugby_league' => 'rugby',
        'hockey' => 'hockey', 'field_hockey' => 'hockey',
        'multi' => 'multi',
    ];

    public const QUERY = <<<'OQL'
[out:json][timeout:180];
area["ISO3166-1"="LK"][admin_level=2]->.lk;
(
  nwr["leisure"~"^(sports_centre|sports_hall|stadium|pitch)$"]["name"](area.lk);
);
out center tags;
OQL;

    /** Fetch from Overpass and import. Returns [created, updated, skipped]. */
    public function run(): array
    {
        $url = config('services.overpass.url');
        $res = Http::timeout(200)->asForm()->withHeaders(['User-Agent' => 'SportsMate/1.0 court-map'])
            ->post($url, ['data' => self::QUERY]);
        if (! $res->successful()) {
            throw new RuntimeException("Overpass returned HTTP {$res->status()}");
        }

        return $this->import($res->json('elements') ?? []);
    }

    /** Import Overpass JSON elements. */
    public function import(array $elements): array
    {
        $created = $updated = $skipped = 0;
        foreach ($elements as $el) {
            $row = $this->map($el);
            if (! $row) {
                $skipped++;
                continue;
            }
            $listing = Listing::firstOrNew(['source_ref' => $row['source_ref']]);
            $listing->fill($row);
            if (! $listing->exists) {
                $created++;
            } elseif ($listing->isDirty()) {
                $updated++;
            }
            $listing->save();
        }

        return [$created, $updated, $skipped];
    }

    /** One Overpass element to listing attributes, or null if it isn't a usable court. */
    public function map(array $el): ?array
    {
        $t = $el['tags'] ?? [];
        $lat = $el['lat'] ?? $el['center']['lat'] ?? null;
        $lng = $el['lon'] ?? $el['center']['lon'] ?? null;
        $name = trim($t['name:en'] ?? $t['name'] ?? '');
        if ($name === '' || $lat === null || $lng === null) {
            return null;
        }
        if (in_array($t['access'] ?? '', ['private', 'no'], true)) {
            return null;
        }
        $sports = collect(preg_split('/\s*;\s*/', strtolower($t['sport'] ?? '')))
            ->map(fn ($s) => self::SPORTS[$s] ?? null)->filter()->unique()->values()->all();
        // A pitch or stadium with no sport we show is a playground or a stadium for something else.
        // A sports centre tagged only with other sports (gyms, yoga) is skipped too.
        if (! $sports && (isset($t['sport']) || ! in_array($t['leisure'] ?? '', ['sports_centre', 'sports_hall'], true))) {
            return null;
        }
        $area = $t['addr:suburb'] ?? $t['addr:city'] ?? $t['addr:district'] ?? $t['is_in:city'] ?? null;
        $address = collect([$t['addr:housenumber'] ?? null, $t['addr:street'] ?? null, $t['addr:city'] ?? null])->filter()->implode(', ');

        return [
            'name' => mb_substr($name, 0, 190),
            'sports' => $sports ?: ['multi'],
            'area' => $area ? mb_substr($area, 0, 190) : null,
            'address' => $address !== '' ? mb_substr($address, 0, 190) : null,
            'lat' => round((float) $lat, 6),
            'lng' => round((float) $lng, 6),
            'phone' => mb_substr($t['phone'] ?? $t['contact:phone'] ?? '', 0, 40) ?: null,
            'website' => mb_substr($t['website'] ?? $t['contact:website'] ?? '', 0, 190) ?: null,
            'source' => 'osm',
            'source_ref' => 'osm:'.($el['type'] ?? 'node').'/'.$el['id'],
        ];
    }
}
