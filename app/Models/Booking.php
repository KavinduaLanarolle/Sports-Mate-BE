<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Booking extends Model
{
    // Stored statuses. "Playing now" is derived from confirmed + clock.
    public const PENDING_PAYMENT = 'pending_payment';
    public const PENDING_VENUE = 'pending_venue';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    /** Minutes an unpaid booking holds its slot. */
    public const HOLD_MINUTES = 10;

    protected $fillable = [
        'reference', 'user_id', 'court_id', 'date', 'start_hour', 'end_hour', 'amount', 'wallet_used', 'status',
        'repeats_weekly', 'series_id', 'cancelled_by', 'cancel_reason', 'refund_amount', 'cancelled_at',
        'confirmed_at', 'hold_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'amount' => 'integer',
            'wallet_used' => 'integer',
            'refund_amount' => 'integer',
            'repeats_weekly' => 'boolean',
            'cancelled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'hold_expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $b) {
            $b->reference ??= static::newReference();
        });
    }

    public static function newReference(): string
    {
        do {
            $ref = 'SM-'.strtoupper(Str::random(6));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Bookings that occupy their slot: live holds, waiting, confirmed. */
    public function scopeOccupying(Builder $q): Builder
    {
        return $q->where(function ($q) {
            $q->whereIn('status', [self::PENDING_VENUE, self::CONFIRMED])
                ->orWhere(fn ($q) => $q->where('status', self::PENDING_PAYMENT)->where('hold_expires_at', '>', now()));
        });
    }

    /** Bookings the player sees in My games (unpaid holds are hidden). */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('status', '!=', self::PENDING_PAYMENT);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d'))->setTime($this->start_hour, 0);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d'))->setTime(0, 0)->addHours($this->end_hour);
    }

    public function hours(): int
    {
        return $this->end_hour - $this->start_hour;
    }

    public function isPast(): bool
    {
        return $this->endsAt()->isPast();
    }

    /** The four player-facing states. */
    public function displayState(): string
    {
        return match (true) {
            $this->status === self::CANCELLED => 'cancelled',
            $this->status === self::PENDING_VENUE => 'waiting',
            $this->status === self::PENDING_PAYMENT => 'unpaid',
            $this->status === self::CONFIRMED && now()->between($this->startsAt(), $this->endsAt()) => 'playing',
            default => 'confirmed',
        };
    }

    public function displayLabel(): string
    {
        return match ($this->displayState()) {
            'cancelled' => $this->cancelled_by === 'venue' ? 'Cancelled by venue' : 'Cancelled',
            'waiting' => 'Waiting for venue',
            'playing' => 'Playing now',
            'unpaid' => 'Awaiting payment',
            default => 'Confirmed',
        };
    }

    public function freeCancelUntil(): Carbon
    {
        return $this->startsAt()->subHours($this->court->venue->free_cancel_hours);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, [self::PENDING_VENUE, self::CONFIRMED, self::PENDING_PAYMENT], true)
            && $this->startsAt()->isFuture();
    }

    /** Full refund before the free-cancel deadline, half after it, none once started. */
    public function refundIfCancelledNow(): int
    {
        if ($this->status === self::PENDING_PAYMENT || ! $this->startsAt()->isFuture()) {
            return 0;
        }

        return now()->lessThanOrEqualTo($this->freeCancelUntil())
            ? $this->amount
            : intdiv($this->amount, 2);
    }

    public function timeLabel(): string
    {
        return format_hour($this->start_hour).' – '.format_hour($this->end_hour);
    }
}
