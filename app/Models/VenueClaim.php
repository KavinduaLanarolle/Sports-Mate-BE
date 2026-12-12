<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueClaim extends Model
{
    public const STATUSES = ['new', 'contacted', 'joined', 'rejected'];

    protected $fillable = ['listing_id', 'venue_name', 'area', 'sports', 'owner_name', 'phone', 'email', 'message', 'status'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
