<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;

/** JSON shapes shared by the API (and therefore the Flutter app). */
class Present
{
    public static function venue(Venue $v, ?float $lat = null, ?float $lng = null, array $extra = []): array
    {
        $courts = $v->relationLoaded('courts') ? $v->courts->where('is_active', true) : collect();

        return array_merge([
            'slug' => $v->slug,
            'name' => $v->name,
            'area' => $v->area,
            'address' => $v->address,
            'lat' => $v->lat,
            'lng' => $v->lng,
            'phone' => $v->phone,
            'description' => $v->description,
            'photo_url' => $v->photo_url,
            'distance_km' => $v->distanceFrom($lat, $lng),
            'opens_at' => $v->opens_at,
            'closes_at' => $v->closes_at,
            'free_cancel_hours' => $v->free_cancel_hours,
            'requires_approval' => $v->requires_approval,
            'price_from' => $courts->min('price_per_hour'),
            'sports' => $courts->map(fn ($c) => $c->sport?->slug)->filter()->unique()->values(),
            'courts' => $courts->values()->map(fn (Court $c) => self::court($c)),
        ], $extra);
    }

    public static function court(Court $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'sport' => $c->sport?->slug,
            'indoor' => $c->indoor,
            'price_per_hour' => $c->price_per_hour,
            'peak_price_per_hour' => $c->peak_price_per_hour,
            'peak_from' => $c->peak_from,
        ];
    }

    public static function booking(Booking $b): array
    {
        $b->loadMissing('court.venue', 'court.sport');

        return [
            'reference' => $b->reference,
            'state' => $b->displayState(),
            'state_label' => $b->displayLabel(),
            'status' => $b->status,
            'date' => $b->date->toDateString(),
            'date_label' => $b->date->format('D j M'),
            'start_hour' => $b->start_hour,
            'end_hour' => $b->end_hour,
            'time_label' => $b->timeLabel(),
            'hours' => $b->hours(),
            'amount' => $b->amount,
            'wallet_used' => $b->wallet_used,
            'repeats_weekly' => $b->repeats_weekly,
            'is_past' => $b->isPast(),
            'free_cancel_until' => $b->status === Booking::CANCELLED ? null : $b->freeCancelUntil()->toIso8601String(),
            'free_cancel_label' => 'Free cancel until '.$b->freeCancelUntil()->format('D g:i A'),
            'refund_if_cancelled_now' => $b->canCancel() ? $b->refundIfCancelledNow() : 0,
            'can_cancel' => $b->canCancel(),
            'refund_amount' => $b->refund_amount,
            'cancelled_by' => $b->cancelled_by,
            'court' => ['id' => $b->court->id, 'name' => $b->court->name, 'indoor' => $b->court->indoor, 'sport' => $b->court->sport->name],
            'venue' => ['slug' => $b->court->venue->slug, 'name' => $b->court->venue->name, 'area' => $b->court->venue->area, 'address' => $b->court->venue->address, 'lat' => $b->court->venue->lat, 'lng' => $b->court->venue->lng, 'approval_reply_minutes' => $b->court->venue->approval_reply_minutes],
        ];
    }

    public static function user(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'phone' => $u->phone, 'email' => $u->email, 'wallet_balance' => $u->wallet_balance];
    }
}
