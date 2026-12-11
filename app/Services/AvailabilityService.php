<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\SlotBlock;
use App\Models\Venue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Hour-by-hour availability for one venue, date and (optional) sport.
     *
     * @return array<int, array{hour:int,label:string,free_court_ids:array<int>,price:int|null,state:string}>
     */
    public function forVenue(Venue $venue, Carbon $date, ?int $sportId = null): array
    {
        $courts = $this->courts($venue, $sportId);
        $busy = $this->busyMap($venue, $courts, $date);
        $now = now();
        $slots = [];

        for ($h = $venue->opens_at; $h < $venue->closes_at; $h++) {
            $startsAt = $date->copy()->setTime($h, 0);
            $free = $courts->filter(fn (Court $c) => empty($busy[$c->id][$h]))->values();
            $past = $startsAt->lessThanOrEqualTo($now);

            $slots[] = [
                'hour' => $h,
                'label' => format_hour($h),
                'free_court_ids' => $past ? [] : $free->pluck('id')->all(),
                'price' => $free->isEmpty() ? null : $free->min(fn (Court $c) => $c->priceForHour($h)),
                'state' => $past ? 'past' : ($free->isEmpty() ? 'taken' : ($free->count() === 1 && $courts->count() > 1 ? 'last' : 'open')),
            ];
        }

        return $slots;
    }

    /** Next N open start times today/that date, for venue cards. */
    public function nextOpen(Venue $venue, Carbon $date, ?int $sportId = null, int $limit = 4): array
    {
        return collect($this->forVenue($venue, $date, $sportId))
            ->filter(fn ($s) => in_array($s['state'], ['open', 'last'], true))
            ->take($limit)
            ->values()
            ->all();
    }

    /** Court ids free for every hour in [start, end). */
    public function freeCourtsForRange(Venue $venue, Carbon $date, int $start, int $end, ?int $sportId = null): Collection
    {
        $courts = $this->courts($venue, $sportId);
        $busy = $this->busyMap($venue, $courts, $date);

        return $courts->filter(function (Court $c) use ($busy, $start, $end) {
            for ($h = $start; $h < $end; $h++) {
                if (! empty($busy[$c->id][$h])) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private function courts(Venue $venue, ?int $sportId): Collection
    {
        return $venue->courts()
            ->where('is_active', true)
            ->when($sportId, fn ($q) => $q->where('sport_id', $sportId))
            ->orderBy('name')
            ->get();
    }

    /** @return array<int, array<int, bool>> court_id => hour => busy */
    private function busyMap(Venue $venue, Collection $courts, Carbon $date): array
    {
        $map = [];
        $ids = $courts->pluck('id');

        Booking::occupying()
            ->whereIn('court_id', $ids)
            ->whereDate('date', $date->toDateString())
            ->get(['court_id', 'start_hour', 'end_hour'])
            ->each(function ($b) use (&$map) {
                for ($h = $b->start_hour; $h < $b->end_hour; $h++) {
                    $map[$b->court_id][$h] = true;
                }
            });

        SlotBlock::where('venue_id', $venue->id)
            ->whereDate('date', $date->toDateString())
            ->get()
            ->each(function (SlotBlock $blk) use (&$map, $ids) {
                $targets = $blk->court_id ? [$blk->court_id] : $ids->all();
                foreach ($targets as $cid) {
                    for ($h = $blk->start_hour; $h < $blk->end_hour; $h++) {
                        $map[$cid][$h] = true;
                    }
                }
            });

        return $map;
    }
}
