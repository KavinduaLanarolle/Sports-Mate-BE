<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = [
        'name', 'slug', 'area', 'address', 'lat', 'lng', 'phone', 'description', 'photo_url',
        'opens_at', 'closes_at', 'free_cancel_hours', 'requires_approval', 'approval_reply_minutes', 'is_active',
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

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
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
