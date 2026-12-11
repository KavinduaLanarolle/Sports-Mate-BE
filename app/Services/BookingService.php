<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Models\WalletTransaction;
use App\Services\Payments\PaymentResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * Price a request without holding anything (used by the review screen).
     *
     * @return array{court: Court, dates: array<Carbon>, skipped: array<Carbon>, per_game: int, total: int}
     */
    public function quote(Venue $venue, int $sportId, Carbon $date, int $start, int $end, ?int $courtId, bool $repeat): array
    {
        $this->assertHours($venue, $date, $start, $end);

        $court = $this->pickCourt($venue, $sportId, $date, $start, $end, $courtId);
        $dates = [$date->copy()];
        $skipped = [];

        if ($repeat) {
            for ($w = 1; $w < config('sportsmate.repeat_weeks'); $w++) {
                $d = $date->copy()->addWeeks($w);
                $free = $this->availability->freeCourtsForRange($venue, $d, $start, $end, $sportId);
                $free->contains('id', $court->id) ? $dates[] = $d : $skipped[] = $d;
            }
        }

        $perGame = $court->priceFor($start, $end);

        return ['court' => $court, 'dates' => $dates, 'skipped' => $skipped, 'per_game' => $perGame, 'total' => $perGame * count($dates)];
    }

    /**
     * Hold the slot(s) and start payment. Wallet balance is used first; if it covers
     * everything the booking is confirmed without a gateway.
     *
     * @return array{booking: Booking, payment: ?Payment}
     */
    public function place(User $user, Venue $venue, int $sportId, Carbon $date, int $start, int $end, ?int $courtId, bool $repeat, bool $useWallet = true): array
    {
        return DB::transaction(function () use ($user, $venue, $sportId, $date, $start, $end, $courtId, $repeat, $useWallet) {
            // Serialise writers on this venue so two players can't take the same slot.
            Venue::whereKey($venue->id)->lockForUpdate()->first();
            $user = User::whereKey($user->id)->lockForUpdate()->first();

            $q = $this->quote($venue, $sportId, $date, $start, $end, $courtId, $repeat);
            $walletUse = $useWallet ? min($user->wallet_balance, $q['total']) : 0;
            $due = $q['total'] - $walletUse;

            $first = null;
            foreach ($q['dates'] as $i => $d) {
                $b = Booking::create([
                    'user_id' => $user->id,
                    'court_id' => $q['court']->id,
                    'date' => $d->toDateString(),
                    'start_hour' => $start,
                    'end_hour' => $end,
                    'amount' => $q['per_game'],
                    'wallet_used' => $i === 0 ? $walletUse : 0,
                    'status' => Booking::PENDING_PAYMENT,
                    'repeats_weekly' => $repeat,
                    'series_id' => $first?->id,
                    'hold_expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
                ]);
                $first ??= $b;
            }
            if ($repeat) {
                $first->update(['series_id' => $first->id]);
            }

            if ($walletUse > 0) {
                $user->decrement('wallet_balance', $walletUse);
                WalletTransaction::create([
                    'user_id' => $user->id, 'booking_id' => $first->id, 'amount' => -$walletUse,
                    'description' => 'Paid for '.$first->reference,
                ]);
            }

            if ($due === 0) {
                $this->markPaid($first);

                return ['booking' => $first->fresh(), 'payment' => null];
            }

            $payment = Payment::create([
                'booking_id' => $first->id,
                'provider' => config('sportsmate.payment_driver'),
                'order_id' => $first->reference.'-'.Str::upper(Str::random(4)),
                'amount' => $due,
            ]);

            return ['booking' => $first, 'payment' => $payment];
        });
    }

    public function handlePaymentResult(PaymentResult $result): ?Booking
    {
        return DB::transaction(function () use ($result) {
            $payment = Payment::where('order_id', $result->orderId)->lockForUpdate()->first();
            if (! $payment || $payment->status === 'paid') {
                return $payment?->booking;
            }
            if ($result->amount !== null && $result->amount < $payment->amount) {
                $payment->update(['status' => 'failed', 'payload' => $result->raw]);

                return $payment->booking;
            }

            $payment->update([
                'status' => $result->paid ? 'paid' : 'failed',
                'provider_ref' => $result->providerRef,
                'payload' => $result->raw,
            ]);

            if ($result->paid) {
                $this->markPaid($payment->booking);
            }

            return $payment->booking->fresh();
        });
    }

    /** Paid: confirm, or wait for the venue if it approves bookings by hand. */
    private function markPaid(Booking $first): void
    {
        $venue = $first->court->venue;
        $status = $venue->requires_approval ? Booking::PENDING_VENUE : Booking::CONFIRMED;

        $this->series($first)->each(fn (Booking $b) => $b->update([
            'status' => $status,
            'hold_expires_at' => null,
            'confirmed_at' => $status === Booking::CONFIRMED ? now() : null,
        ]));
    }

    public function approve(Booking $booking): void
    {
        $this->series($booking)
            ->where('status', Booking::PENDING_VENUE)
            ->each(fn (Booking $b) => $b->update(['status' => Booking::CONFIRMED, 'confirmed_at' => now()]));
    }

    /** Cancel one booking. Refunds go to the Sports Mate Wallet straight away. */
    public function cancel(Booking $booking, string $by, ?string $reason = null): int
    {
        return DB::transaction(function () use ($booking, $by, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->with('court.venue')->first();
            if ($booking->status === Booking::CANCELLED) {
                return 0;
            }
            if ($by === 'user' && ! $booking->canCancel()) {
                throw ValidationException::withMessages(['booking' => 'This game has already started.']);
            }

            // The venue (or system) cancelling always refunds in full.
            $refund = match (true) {
                $booking->status === Booking::PENDING_PAYMENT => $booking->wallet_used,
                $by === 'user' => $booking->refundIfCancelledNow(),
                default => $booking->amount,
            };

            $booking->update([
                'status' => Booking::CANCELLED,
                'cancelled_by' => $by,
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
                'refund_amount' => $refund,
                'hold_expires_at' => null,
            ]);

            if ($refund > 0) {
                $booking->user()->increment('wallet_balance', $refund);
                WalletTransaction::create([
                    'user_id' => $booking->user_id, 'booking_id' => $booking->id, 'amount' => $refund,
                    'description' => 'Refund for '.$booking->reference,
                ]);
            }

            return $refund;
        });
    }

    /** Release unpaid holds whose time ran out (also returns any wallet used). */
    public function releaseExpiredHolds(): int
    {
        $n = 0;
        Booking::where('status', Booking::PENDING_PAYMENT)
            ->where('hold_expires_at', '<=', now())
            ->get()
            ->each(function (Booking $b) use (&$n) {
                $this->cancel($b, 'system', 'Payment not completed');
                $n++;
            });

        return $n;
    }

    private function series(Booking $b)
    {
        return $b->series_id
            ? Booking::where('series_id', $b->series_id)->get()
            : collect([$b]);
    }

    private function assertHours(Venue $venue, Carbon $date, int $start, int $end): void
    {
        if ($end <= $start || $start < $venue->opens_at || $end > $venue->closes_at) {
            throw ValidationException::withMessages(['start' => 'Pick a time between '.format_hour($venue->opens_at).' and '.format_hour($venue->closes_at).'.']);
        }
        if ($end - $start > 4) {
            throw ValidationException::withMessages(['end' => 'You can book up to 4 hours at a time.']);
        }
        if ($date->copy()->setTime($start, 0)->isPast()) {
            throw ValidationException::withMessages(['start' => 'That time has passed. Pick a later slot.']);
        }
    }

    private function pickCourt(Venue $venue, int $sportId, Carbon $date, int $start, int $end, ?int $courtId): Court
    {
        $free = $this->availability->freeCourtsForRange($venue, $date, $start, $end, $sportId);
        $court = $courtId ? $free->firstWhere('id', $courtId) : $free->sortBy(fn (Court $c) => $c->priceFor($start, $end))->first();

        if (! $court) {
            throw ValidationException::withMessages(['start' => 'Someone just took that time. Pick another slot.']);
        }

        return $court;
    }
}
