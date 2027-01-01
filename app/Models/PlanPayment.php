<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanPayment extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected'];

    protected $fillable = ['venue_id', 'user_id', 'amount', 'months', 'paid_on', 'bank_reference', 'receipt_name', 'receipt_mime', 'receipt_data', 'status', 'admin_note', 'reviewed_at'];

    protected $hidden = ['receipt_data'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'reviewed_at' => 'datetime', 'amount' => 'integer', 'months' => 'integer'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
