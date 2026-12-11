<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    protected $fillable = ['venue_id', 'sport_id', 'name', 'indoor', 'price_per_hour', 'peak_price_per_hour', 'peak_from', 'is_active'];

    protected function casts(): array
    {
        return [
            'indoor' => 'boolean',
            'is_active' => 'boolean',
            'price_per_hour' => 'integer',
            'peak_price_per_hour' => 'integer',
            'peak_from' => 'integer',
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function priceForHour(int $hour): int
    {
        if ($this->peak_price_per_hour && $this->peak_from !== null && $hour >= $this->peak_from) {
            return $this->peak_price_per_hour;
        }

        return $this->price_per_hour;
    }

    public function priceFor(int $start, int $end): int
    {
        $total = 0;
        for ($h = $start; $h < $end; $h++) {
            $total += $this->priceForHour($h);
        }

        return $total;
    }
}
