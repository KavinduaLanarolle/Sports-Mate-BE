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
[out:json][timeout:25];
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
        $res = Http::timeout(28)->asForm()->withHeaders(['User-Agent' => 'SportsMate/1.0 court-map'])
            ->post($url, ['data' => self::QUERY]);
        if (! $res->successful()) {
            throw new RuntimeException("Overpass returned HTTP {$res->status()}");
        }

        return $this->import($res->json('elements') ?? []);
    }

    /** Import Overpass JSON elements in bulk (fast enough for a 30 s serverless request). */
    public function import(array $elements): array
    {
        $rows = [];
        $skipped = 0;
        foreach ($elements as $el) {
            $row = $this->map($el);
            $row ? $rows[$row['source_ref']] = $row : $skipped++;
        }
        $existing = Listing::whereIn('source_ref', array_keys($rows))->pluck('source_ref')->flip();
        $created = count(array_diff_key($rows, $existing->all()));
        $now = now();
        foreach (array_chunk(array_values($rows), 300) as $chunk) {
            Listing::upsert(
                array_map(fn ($r) => [...$r, 'sports' => json_encode($r['sports']), 'created_at' => $now, 'updated_at' => $now], $chunk),
                ['source_ref'],
                // Admin choices (hidden, linked venue) are kept.
                ['name', 'sports', 'area', 'address', 'lat', 'lng', 'phone', 'website', 'updated_at'],
            );
        }

        return [$created, count($rows) - $created, $skipped];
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
