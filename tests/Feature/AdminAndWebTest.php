<?php

namespace Tests\Feature;

use App\Mail\SignInCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Book a court')->assertSee('/demo/index.html');
        $this->assertFileExists(public_path('demo/index.html'));
        $this->assertFileExists(public_path('demo/canvaskit/chromium/canvaskit.wasm'));
        $this->get('/book')->assertOk()->assertSee('Book a court');
        $this->get('/venues/nugegoda-smash-hub')->assertOk()->assertSee('Pick your time');
        $this->get('/signin')->assertOk();
    }

    public function test_admin_requires_login_and_admin_role(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $player = User::create(['email' => 'player@example.com']);
        $this->actingAs($player)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_log_in_and_see_every_page(): void
    {
        $this->post('/admin/login', ['email' => 'admin@sportsmate.lk', 'password' => 'password'])->assertRedirect('/admin');
        foreach (['/admin', '/admin/bookings', '/admin/slots', '/admin/venues', '/admin/venues/create', '/admin/venues/rajagiriya-arena/edit', '/admin/sports'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/admin/login', ['email' => 'admin@sportsmate.lk', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_add_venue_and_court(): void
    {
        $admin = User::where('is_admin', true)->first();
        $this->actingAs($admin)->post('/admin/venues', [
            'name' => 'Galle Smash', 'area' => 'Galle', 'opens_at' => 7, 'closes_at' => 21,
            'free_cancel_hours' => 6, 'approval_reply_minutes' => 30, 'is_active' => 1,
        ])->assertRedirect('/admin/venues/galle-smash/edit');
        $this->actingAs($admin)->post('/admin/venues/galle-smash/courts', ['name' => 'Court 1', 'sport_id' => \App\Models\Sport::where('slug', 'badminton')->value('id'), 'price_per_hour' => 1500, 'indoor' => 1])->assertRedirect();
        $this->get('/book?sport=badminton')->assertSee('Galle Smash');
    }

    public function test_web_checkout_and_sign_in_flow(): void
    {
        $date = today()->addDay()->toDateString();
        $q = "venue=nugegoda-smash-hub&sport=badminton&date={$date}&start=10&end=12";
        $this->get("/checkout?{$q}")->assertOk()->assertSee('Review &amp; pay', false)->assertSee('LKR 4,000');

        $this->post('/signin/code', ['email' => 'nimal@example.com', 'next' => "/checkout?{$q}"])->assertRedirect('/signin');
        $code = session('otp_debug');
        $this->post('/signin/verify', ['email' => 'nimal@example.com', 'code' => $code, 'next' => "/checkout?{$q}"])->assertRedirect("/checkout?{$q}");

        $r = $this->post('/bookings', ['venue' => 'nugegoda-smash-hub', 'sport' => 'badminton', 'date' => $date, 'start' => 10, 'end' => 12, 'use_wallet' => 1]);
        $r->assertRedirectContains('/pay/');
    }

    public function test_sign_in_code_is_emailed(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/auth/code', ['email' => 'Kamal@Example.com'])->assertOk();
        Mail::assertSent(SignInCode::class, fn ($m) => $m->hasTo('kamal@example.com'));
        $this->postJson('/api/v1/auth/code', ['email' => 'not-an-email'])->assertUnprocessable();
        $this->post('/signin/code', ['email' => '0771234567'])->assertSessionHasErrors('email');
    }

    public function test_players_who_booked_are_sent_to_the_app(): void
    {
        $date = today()->addDay()->toDateString();
        $user = User::create(['email' => 'nimal@example.com', 'wallet_balance' => 100000]);
        $this->actingAs($user)->get('/games')->assertOk();
        $this->get('/app')->assertOk()->assertSee('Your games live')->assertSee('Coming soon');

        $this->post('/bookings', ['venue' => 'nugegoda-smash-hub', 'sport' => 'badminton', 'date' => $date, 'start' => 10, 'end' => 11, 'use_wallet' => 1]);
        $booking = $user->bookings()->first();
        $this->assertNotNull($booking);
        $this->get('/games')->assertRedirect('/app');
        $this->get('/wallet')->assertRedirect('/app');
        $this->get('/games/'.$booking->reference)->assertOk()->assertSee('Your ticket lives in the app.');
        $this->get('/app')->assertSee('Coming up');

        config(['sportsmate.app.only_after_booking' => false]);
        $this->get('/games')->assertOk();
    }

    public function test_week_view_api(): void
    {
        $r = $this->getJson('/api/v1/venues/nugegoda-smash-hub/week')->assertOk();
        $r->assertJsonCount(7, 'days')->assertJsonPath('venue.slug', 'nugegoda-smash-hub')->assertJsonPath('days.0.date', today()->toDateString());
        $this->assertNotEmpty($r->json('courts'));
        $this->assertArrayHasKey('free', $r->json('days.1.slots.0'));
        $this->getJson('/api/v1/venues/nugegoda-smash-hub/week?sport=futsal')->assertOk();
        $this->assertFileExists(public_path('data/lk-districts.json'));
    }
}
