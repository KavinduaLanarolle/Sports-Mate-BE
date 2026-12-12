<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Services\Payments\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;
    private Sport $sport;
    private Court $c1;
    private Court $c2;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:00', 'Asia/Colombo'));
        $this->sport = Sport::create(['name' => 'Badminton', 'slug' => 'badminton']);
        $this->venue = Venue::create(['name' => 'Test Hall', 'slug' => 'test-hall', 'area' => 'Nugegoda', 'opens_at' => 6, 'closes_at' => 22, 'free_cancel_hours' => 4]);
        $this->c1 = $this->venue->courts()->create(['name' => 'Court 1', 'sport_id' => $this->sport->id, 'price_per_hour' => 2000, 'peak_price_per_hour' => 3000, 'peak_from' => 18]);
        $this->c2 = $this->venue->courts()->create(['name' => 'Court 2', 'sport_id' => $this->sport->id, 'price_per_hour' => 2500]);
    }

    private function player(int $wallet = 0): User
    {
        return User::create(['email' => 'nimal@example.com', 'name' => 'Nimal', 'wallet_balance' => $wallet]);
    }

    private function book(User $u, array $extra = [])
    {
        return $this->actingAs($u, 'sanctum')->postJson('/api/v1/bookings', array_merge([
            'venue' => 'test-hall', 'sport' => 'badminton', 'date' => '2026-12-14', 'start_hour' => 18, 'end_hour' => 20,
        ], $extra));
    }

    private function pay(string $orderId, string $status = 'paid')
    {
        return $this->post('/pay/test', ['order_id' => $orderId, 'status' => $status, 'sig' => FakeGateway::sign($orderId, $status)]);
    }

    public function test_results_list_shows_next_open_times(): void
    {
        $r = $this->getJson('/api/v1/venues?sport=badminton&date=2026-12-14')->assertOk();
        $r->assertJsonPath('data.0.slug', 'test-hall');
        $r->assertJsonPath('data.0.next_open.0.hour', 9); // 8:00 has started, so 9:00 is next
        $r->assertJsonPath('data.0.price_from', 2000);
    }

    public function test_picks_cheapest_free_court_and_prices_peak_hours(): void
    {
        $r = $this->book($this->player())->assertCreated();
        // Court 1: 3000+3000 at peak = 6000; Court 2: 2500*2 = 5000 -> Court 2 is cheaper
        $r->assertJsonPath('data.court.name', 'Court 2')->assertJsonPath('data.amount', 5000);
        $this->assertNotNull($r->json('payment.checkout_url'));
    }

    public function test_payment_confirms_and_slot_cannot_be_double_booked(): void
    {
        $u = $this->player();
        $order = $this->book($u, ['court_id' => $this->c1->id])->json('payment.order_id');
        $this->pay($order)->assertRedirect();
        $this->assertSame(Booking::CONFIRMED, Booking::first()->status);

        $other = User::create(['email' => 'other@example.com']);
        $this->book($other, ['court_id' => $this->c1->id, 'start_hour' => 19, 'end_hour' => 21])->assertStatus(422);
    }

    public function test_unpaid_hold_blocks_slot_until_it_expires(): void
    {
        $this->book($this->player(), ['court_id' => $this->c1->id]);
        $other = User::create(['email' => 'other@example.com']);
        $this->book($other, ['court_id' => $this->c1->id])->assertStatus(422);

        Carbon::setTestNow(now()->addMinutes(Booking::HOLD_MINUTES + 1));
        $this->artisan('bookings:release-holds')->assertSuccessful();
        $this->book($other, ['court_id' => $this->c1->id])->assertCreated();
    }

    public function test_bad_signature_is_rejected(): void
    {
        $order = $this->book($this->player())->json('payment.order_id');
        $this->post('/pay/test', ['order_id' => $order, 'status' => 'paid', 'sig' => 'nope'])->assertStatus(400);
        $this->assertSame('initiated', Payment::first()->status);
    }

    public function test_wallet_covers_booking_without_gateway(): void
    {
        $u = $this->player(10000);
        $r = $this->book($u)->assertCreated();
        $this->assertNull($r->json('payment'));
        $r->assertJsonPath('data.state', 'confirmed');
        $this->assertSame(5000, $u->fresh()->wallet_balance);
    }

    public function test_venue_approval_puts_booking_in_waiting_state(): void
    {
        $this->venue->update(['requires_approval' => true]);
        $order = $this->book($this->player())->json('payment.order_id');
        $this->pay($order);
        $b = Booking::first();
        $this->assertSame('waiting', $b->displayState());

        $admin = User::create(['email' => 'a@x.lk', 'password' => 'secret123', 'is_admin' => true]);
        $this->actingAs($admin)->post("/admin/bookings/{$b->reference}/approve")->assertRedirect();
        $this->assertSame('confirmed', $b->fresh()->displayState());
    }

    public function test_cancel_refunds_in_full_before_deadline_and_half_after(): void
    {
        $u = $this->player(20000);
        $ref = $this->book($u)->json('data.reference');
        $this->actingAs($u, 'sanctum')->postJson("/api/v1/bookings/{$ref}/cancel")->assertJsonPath('refund', 5000);

        $ref2 = $this->book($u, ['start_hour' => 12, 'end_hour' => 13])->json('data.reference');
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:30', 'Asia/Colombo')); // within 4 hours of 12:00
        $this->actingAs($u, 'sanctum')->postJson("/api/v1/bookings/{$ref2}/cancel")->assertJsonPath('refund', 1000);
    }

    public function test_repeat_weekly_creates_series_and_skips_taken_weeks(): void
    {
        $blocker = User::create(['email' => 'blocker@example.com', 'wallet_balance' => 100000]);
        // Take both courts on the 3rd week.
        foreach ([$this->c1, $this->c2] as $c) {
            $this->book($blocker, ['court_id' => $c->id, 'date' => '2026-12-28']);
        }
        $u = $this->player(100000);
        $r = $this->book($u, ['repeats_weekly' => true])->assertCreated();
        $this->assertSame(3, Booking::where('user_id', $u->id)->count());
        $this->assertSame(15000, 100000 - $u->fresh()->wallet_balance);
        $r->assertJsonPath('data.repeats_weekly', true);
    }

    public function test_admin_block_removes_slots(): void
    {
        $admin = User::create(['email' => 'a@x.lk', 'password' => 'secret123', 'is_admin' => true]);
        $this->actingAs($admin)->post('/admin/slots', ['venue_id' => $this->venue->id, 'date' => '2026-12-14', 'start_hour' => 6, 'end_hour' => 22])->assertRedirect();
        $slots = $this->getJson('/api/v1/venues/test-hall/availability?date=2026-12-14')->json('data');
        $this->assertEmpty(array_filter($slots, fn ($s) => $s['free_court_ids']));
    }

    public function test_quote_works_before_sign_in(): void
    {
        $this->postJson('/api/v1/bookings/quote', ['venue' => 'test-hall', 'sport' => 'badminton', 'date' => '2026-12-14', 'start_hour' => 18, 'end_hour' => 20])
            ->assertOk()->assertJsonPath('data.total', 5000);
    }

    public function test_otp_sign_in_issues_token(): void
    {
        $code = $this->postJson('/api/v1/auth/code', ['email' => ' Nimal@Example.com '])->assertOk()->json('debug_code');
        $this->postJson('/api/v1/auth/verify', ['email' => 'nimal@example.com', 'code' => '000000'])->assertStatus(422);
        $token = $this->postJson('/api/v1/auth/verify', ['email' => 'NIMAL@example.com', 'code' => $code, 'name' => 'Nimal'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/me')->assertJsonPath('data.email', 'nimal@example.com');
    }
}
