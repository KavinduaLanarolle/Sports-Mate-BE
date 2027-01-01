<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\VenueClaim;
use App\Services\Directory\OsmCourtImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourtMapTest extends TestCase
{
    use RefreshDatabase;

    private array $elements = [
        ['type' => 'way', 'id' => 101, 'center' => ['lat' => 6.9, 'lon' => 79.86], 'tags' => ['leisure' => 'sports_centre', 'name' => 'Shuttle Hall', 'sport' => 'badminton;table_tennis', 'phone' => '+94 11 234 5678', 'addr:city' => 'Colombo']],
        ['type' => 'node', 'id' => 102, 'lat' => 7.29, 'lon' => 80.63, 'tags' => ['leisure' => 'pitch', 'name' => 'Kandy Futsal', 'sport' => 'soccer']],
        ['type' => 'way', 'id' => 103, 'center' => ['lat' => 7.0, 'lon' => 80.0], 'tags' => ['leisure' => 'pitch', 'sport' => 'soccer']],                       // no name
        ['type' => 'way', 'id' => 104, 'center' => ['lat' => 7.0, 'lon' => 80.0], 'tags' => ['leisure' => 'sports_centre', 'name' => 'Iron Gym', 'sport' => 'fitness']], // a gym
        ['type' => 'way', 'id' => 105, 'center' => ['lat' => 7.0, 'lon' => 80.0], 'tags' => ['leisure' => 'pitch', 'name' => 'Club court', 'sport' => 'tennis', 'access' => 'private']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_osm_import_keeps_named_public_courts_and_is_idempotent(): void
    {
        $importer = app(OsmCourtImporter::class);
        $this->assertSame([2, 0, 3], $importer->import($this->elements));
        Listing::where('source_ref', 'osm:way/101')->update(['is_hidden' => true]);
        $this->assertSame([0, 2, 3], $importer->import($this->elements));
        $this->assertTrue(Listing::where('source_ref', 'osm:way/101')->value('is_hidden'), 'Admin choices survive a refresh');

        $hall = Listing::where('source_ref', 'osm:way/101')->first();
        $this->assertSame(['badminton', 'table-tennis'], $hall->sports);
        $this->assertSame('Colombo', $hall->area);
        $this->assertSame(['football'], Listing::where('source_ref', 'osm:node/102')->first()->sports);
    }

    public function test_import_command_fetches_from_overpass(): void
    {
        Http::fake(['*' => Http::response(['elements' => $this->elements])]);
        $this->artisan('sportsmate:import-courts')->assertSuccessful();
        $this->assertSame(2, Listing::count());
        $this->artisan('sportsmate:import-courts --if-empty')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_map_api_marks_partners_and_listings_and_filters_by_sport(): void
    {
        app(OsmCourtImporter::class)->import($this->elements);

        $all = $this->getJson('/api/v1/map')->assertOk()->json('data');
        $this->assertCount(5 + 2, $all);
        $partner = collect($all)->firstWhere('name', 'Rajagiriya Arena');
        $this->assertSame('partner', $partner['kind']);
        $this->assertContains('football', $partner['sports']);
        $this->assertContains('futsal', $partner['booking_sports']);
        $this->assertSame('listing', collect($all)->firstWhere('name', 'Shuttle Hall')['kind']);

        $football = collect($this->getJson('/api/v1/map?sport=football')->json('data'))->pluck('name');
        $this->assertEqualsCanonicalizing(['Rajagiriya Arena', 'Kandy Futsal'], $football->all());

        // A listing linked to a partner venue isn't shown twice; hidden ones aren't shown.
        Listing::where('name', 'Shuttle Hall')->update(['is_hidden' => true]);
        $this->assertCount(6, $this->getJson('/api/v1/map')->json('data'));
    }

    public function test_pages_render(): void
    {
        app(OsmCourtImporter::class)->import($this->elements);
        $this->get('/')->assertOk()->assertSee('Every court in Sri Lanka.')->assertSee('isle-pins', false);
        $this->get('/map')->assertOk()->assertSee('Shuttle Hall');
        $this->get('/map?sport=badminton')->assertOk()->assertDontSee('Kandy Futsal');
        $id = Listing::first()->id;
        $this->get("/owners?listing={$id}")->assertOk()->assertSee('Claim this venue');
    }

    public function test_owner_can_claim_a_listing_on_web_and_api(): void
    {
        app(OsmCourtImporter::class)->import($this->elements);
        $listing = Listing::first();
        $this->post('/owners', ['listing_id' => $listing->id, 'venue_name' => $listing->name, 'owner_name' => 'Nimal', 'phone' => '0771234567'])
            ->assertRedirect('/owners')->assertSessionHas('status');
        $this->postJson('/api/v1/claims', ['venue_name' => 'New Courts', 'owner_name' => 'Kamal', 'phone' => '+94 77 123 4567'])->assertCreated();
        $this->postJson('/api/v1/claims', ['venue_name' => 'X', 'owner_name' => 'Y', 'phone' => 'call me'])->assertUnprocessable();
        $this->assertSame(2, VenueClaim::count());
        $this->assertSame($listing->id, VenueClaim::first()->listing_id);
    }

    public function test_admin_can_manage_map_and_requests(): void
    {
        app(OsmCourtImporter::class)->import($this->elements);
        VenueClaim::create(['venue_name' => 'New Courts', 'owner_name' => 'Kamal', 'phone' => '0771234567']);
        $this->post('/admin/login', ['email' => 'admin@sportsmate.lk', 'password' => 'password']);
        $this->get('/admin/courts')->assertOk()->assertSee('Shuttle Hall');
        $this->get('/admin/claims')->assertOk()->assertSee('New Courts');

        $listing = Listing::first();
        $this->put("/admin/courts/{$listing->id}", ['is_hidden' => 1])->assertRedirect();
        $this->assertTrue($listing->fresh()->is_hidden);
        $this->put('/admin/claims/'.VenueClaim::first()->id, ['status' => 'contacted'])->assertRedirect();
        $this->assertSame('contacted', VenueClaim::first()->status);

        Http::fake(['*' => Http::response('busy', 504)]);
        $this->post('/admin/courts/import')->assertRedirect()->assertSessionHasErrors('import');
    }
}
