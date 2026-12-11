<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'provider', 'order_id', 'amount', 'currency', 'status', 'provider_ref', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'amount' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
