<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\PlanPayment;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OwnerPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['sportsmate.owners.trial_days' => 30, 'sportsmate.owners.grace_days' => 7, 'sportsmate.owners.monthly_fee' => 2500]);
    }

    private function register(User $owner, array $extra = []): Venue
    {
        $badminton = Sport::where('slug', 'badminton')->first();
        $this->actingAs($owner)->post('/owners/join', $extra + [
            'venue_name' => 'Shuttle Arena', 'area' => 'Maharagama', 'opens_at' => 6, 'closes_at' => 22,
            'courts' => [$badminton->id => ['count' => 3, 'price' => 2200]],
        ])->assertRedirect('/owner');

        return $owner->venues()->firstOrFail();
    }

    public function test_owner_registers_and_goes_live_on_a_trial(): void
    {
        $this->get('/owners/join')->assertRedirect();
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->get('/owners/join')->assertOk()->assertSee('Go live, free for 30 days');

        $this->post('/owners/join', ['venue_name' => 'X', 'area' => 'Y', 'opens_at' => 6, 'closes_at' => 22, 'courts' => []])->assertSessionHasErrors('courts');

        $listing = Listing::create(['name' => 'Shuttle Arena', 'sports' => ['badminton'], 'area' => 'Maharagama', 'lat' => 6.85, 'lng' => 79.92, 'source' => 'osm', 'source_ref' => 'way/9']);
        $venue = $this->register($owner, ['listing_id' => $listing->id]);

        $this->assertSame(3, $venue->courts()->count());
        $this->assertSame('trial', $venue->planState());
        $this->assertSame($venue->id, $listing->fresh()->venue_id);
        $this->assertEqualsWithDelta(6.85, $venue->lat, 0.001);
        $this->get('/owner')->assertOk()->assertSee('Free trial')->assertSee($venue->planReference());
        $this->get('/venues/'.$venue->slug)->assertOk();
        $this->get('/owners/join')->assertRedirect('/owner');
    }

    public function test_venue_hides_after_trial_and_grace_until_payment_is_approved(): void
    {
        $owner = User::create(['email' => 'owner@example.com']);
        $venue = $this->register($owner);

        $this->travel(36)->days();
        $this->assertSame('grace', $venue->fresh()->planState());
        $this->assertTrue(Venue::active()->whereKey($venue->id)->exists());

        $this->travel(3)->days();
        $venue->refresh();
        $this->assertSame('expired', $venue->planState());
        $this->assertFalse(Venue::active()->whereKey($venue->id)->exists());
        $this->get('/venues/'.$venue->slug)->assertNotFound();
        $this->actingAs($owner)->get('/owner')->assertSee('Paused');

        $this->post("/owner/venues/{$venue->slug}/payments", [
            'months' => 3, 'amount' => 7500, 'paid_on' => today()->toDateString(),
            'receipt' => UploadedFile::fake()->image('receipt.jpg', 600, 900),
        ])->assertRedirect()->assertSessionHas('status');
        $payment = PlanPayment::firstOrFail();
        $this->assertSame('pending', $payment->status);

        $this->post("/owner/venues/{$venue->slug}/payments", ['months' => 1, 'amount' => 2500, 'paid_on' => today()->toDateString(),
            'receipt' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('receipt');

        $other = User::create(['email' => 'other@example.com']);
        $this->actingAs($other)->post("/owner/venues/{$venue->slug}/payments", [])->assertNotFound();

        $admin = User::where('is_admin', true)->first() ?? User::create(['email' => 'admin@example.com', 'is_admin' => true]);
        $this->actingAs($admin)->get('/admin/plans')->assertOk()->assertSee('Shuttle Arena');
        $this->get("/admin/plans/{$payment->id}/receipt")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->put("/admin/plans/{$payment->id}", ['action' => 'approve'])->assertRedirect();

        $venue->refresh();
        $this->assertSame('paid', $venue->planState());
        $this->assertSame(today()->addMonthsNoOverflow(3)->subDay()->toDateString(), $venue->paid_until->toDateString());
        $this->assertTrue(Venue::active()->whereKey($venue->id)->exists());

        $this->actingAs($owner)->get('/admin/plans')->assertForbidden();
    }

    public function test_team_added_venues_have_no_plan(): void
    {
        $venue = Venue::whereNull('owner_id')->firstOrFail();
        $this->assertSame('none', $venue->planState());
        $this->travel(400)->days();
        $this->assertTrue($venue->fresh()->isLive());
    }
}
