<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = [
        'name', 'slug', 'area', 'address', 'lat', 'lng', 'phone', 'description', 'photo_url',
        'opens_at', 'closes_at', 'free_cancel_hours', 'requires_approval', 'approval_reply_minutes', 'is_active',
        'owner_id', 'trial_ends_at', 'paid_until',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'opens_at' => 'integer',
            'closes_at' => 'integer',
            'free_cancel_hours' => 'integer',
            'requires_approval' => 'boolean',
            'approval_reply_minutes' => 'integer',
            'is_active' => 'boolean',
            'trial_ends_at' => 'datetime',
            'paid_until' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(SlotBlock::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function planPayments(): HasMany
    {
        return $this->hasMany(PlanPayment::class);
    }

    /** Switched on, and (for owner-registered venues) in the trial, paid up, or within the grace days. */
    public function scopeActive(Builder $q): Builder
    {
        $grace = (int) config('sportsmate.owners.grace_days');

        return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('owner_id')
            ->orWhere('trial_ends_at', '>=', now()->subDays($grace))
            ->orWhereDate('paid_until', '>=', today()->subDays($grace)));
    }

    public function isLive(): bool
    {
        return $this->is_active && $this->planState() !== 'expired';
    }

    /** none (added by the team) | trial | paid | grace | expired */
    public function planState(): string
    {
        if (! $this->owner_id) {
            return 'none';
        }
        $end = $this->planEndsAt();
        if ($end->gte(now())) {
            return $this->paid_until && $this->paid_until->endOfDay()->gte(now()) ? 'paid' : 'trial';
        }

        return $end->copy()->addDays((int) config('sportsmate.owners.grace_days'))->gte(now()) ? 'grace' : 'expired';
    }

    /** When the trial or the last paid month runs out, whichever is later. */
    public function planEndsAt(): \Carbon\CarbonInterface
    {
        $trial = $this->trial_ends_at ?? now()->subYear();
        $paid = $this->paid_until?->copy()->endOfDay() ?? now()->subYear();

        return $trial->gt($paid) ? $trial : $paid;
    }

    /** The reference owners write on their bank transfer. */
    public function planReference(): string
    {
        return 'SM'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Straight-line distance in km from a point, or null if either side has no location. */
    public function distanceFrom(?float $lat, ?float $lng): ?float
    {
        if ($lat === null || $lng === null || $this->lat === null || $this->lng === null) {
            return null;
        }
        $r = 6371;
        $dLat = deg2rad($this->lat - $lat);
        $dLng = deg2rad($this->lng - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($this->lat)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }
}
