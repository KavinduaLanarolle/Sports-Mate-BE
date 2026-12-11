<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotBlock extends Model
{
    protected $fillable = ['venue_id', 'court_id', 'date', 'start_hour', 'end_hour', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'start_hour' => 'integer', 'end_hour' => 'integer'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}
