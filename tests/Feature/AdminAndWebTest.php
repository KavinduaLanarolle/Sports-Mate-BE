<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->get('/')->assertOk()->assertSee('Book a court');
        $this->get('/book')->assertOk()->assertSee('Book a court');
        $this->get('/venues/nugegoda-smash-hub')->assertOk()->assertSee('Pick your time');
        $this->get('/signin')->assertOk();
    }

    public function test_admin_requires_login_and_admin_role(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $player = User::create(['phone' => '+94771111111']);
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
        $this->get('/?sport=badminton')->assertSee('Galle Smash');
    }

    public function test_web_checkout_and_sign_in_flow(): void
    {
        $date = today()->addDay()->toDateString();
        $q = "venue=nugegoda-smash-hub&sport=badminton&date={$date}&start=10&end=12";
        $this->get("/checkout?{$q}")->assertOk()->assertSee('Review &amp; pay', false)->assertSee('LKR 4,000');

        $this->post('/signin/code', ['phone' => '0771234567', 'next' => "/checkout?{$q}"])->assertRedirect('/signin');
        $code = session('otp_debug');
        $this->post('/signin/verify', ['phone' => '+94771234567', 'code' => $code, 'next' => "/checkout?{$q}"])->assertRedirect("/checkout?{$q}");

        $r = $this->post('/bookings', ['venue' => 'nugegoda-smash-hub', 'sport' => 'badminton', 'date' => $date, 'start' => 10, 'end' => 12, 'use_wallet' => 1]);
        $r->assertRedirectContains('/pay/');
    }
}
