<?php

namespace Database\Seeders;

use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => env('ADMIN_EMAIL', 'admin@sportsmate.lk')], [
            'name' => 'Sports Mate Admin',
            'password' => env('ADMIN_PASSWORD', 'password'),
            'is_admin' => true,
        ]);

        $sports = collect(['Badminton', 'Futsal', 'Cricket nets', 'Tennis', 'Basketball'])
            ->mapWithKeys(fn ($n, $i) => [$n => Sport::updateOrCreate(['slug' => str($n)->slug()], ['name' => $n, 'sort' => $i])]);

        // Sample venues: illustrative names and prices for development only.
        $venues = [
            ['Nugegoda Smash Hub', 'Nugegoda', 6.8721, 79.8890, false, [
                ['Court 1', 'Badminton', 2400, 3200, 17], ['Court 2', 'Badminton', 2400, 3200, 17], ['Court 3', 'Badminton', 2000, null, null],
            ]],
            ['Rajagiriya Arena', 'Rajagiriya', 6.9094, 79.8945, true, [
                ['Futsal A', 'Futsal', 6500, 8000, 18], ['Futsal B', 'Futsal', 6000, 7500, 18], ['Court 1', 'Badminton', 2600, null, null],
            ]],
            ['Colombo 7 Tennis Club', 'Colombo 7', 6.9061, 79.8636, false, [
                ['Clay 1', 'Tennis', 3500, null, null], ['Hard 1', 'Tennis', 3000, null, null],
            ]],
            ['Dehiwala Cricket Nets', 'Dehiwala', 6.8511, 79.8659, false, [
                ['Net 1', 'Cricket nets', 3000, 3800, 17], ['Net 2', 'Cricket nets', 3000, 3800, 17], ['Bowling machine', 'Cricket nets', 4500, null, null],
            ]],
            ['Kandy Hoops Centre', 'Kandy', 7.2906, 80.6337, false, [
                ['Main court', 'Basketball', 5000, null, null], ['Court 1', 'Badminton', 1800, null, null],
            ]],
        ];

        foreach ($venues as [$name, $area, $lat, $lng, $approval, $courts]) {
            $venue = Venue::updateOrCreate(['slug' => str($name)->slug()], [
                'name' => $name, 'area' => $area, 'address' => "{$area}, Sri Lanka", 'lat' => $lat, 'lng' => $lng,
                'opens_at' => 6, 'closes_at' => 22, 'free_cancel_hours' => 4,
                'requires_approval' => $approval, 'approval_reply_minutes' => 30, 'is_active' => true,
                'description' => 'Sample venue for development.',
            ]);
            foreach ($courts as [$cName, $sport, $price, $peak, $peakFrom]) {
                $venue->courts()->updateOrCreate(['name' => $cName], [
                    'sport_id' => $sports[$sport]->id, 'price_per_hour' => $price,
                    'peak_price_per_hour' => $peak, 'peak_from' => $peakFrom, 'indoor' => $sport !== 'Tennis',
                ]);
            }
        }
    }
}
