<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A court on the map. Not bookable until it is linked to a partner Venue. */
class Listing extends Model
{
    protected $fillable = [
        'name', 'sports', 'area', 'address', 'lat', 'lng', 'phone', 'website',
        'source', 'source_ref', 'venue_id', 'is_hidden',
    ];

    protected function casts(): array
    {
        return ['sports' => 'array', 'lat' => 'float', 'lng' => 'float', 'is_hidden' => 'boolean'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_hidden', false);
    }
}
