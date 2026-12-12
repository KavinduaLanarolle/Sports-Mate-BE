<?php

use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:release-holds', function (BookingService $service) {
    $this->info($service->releaseExpiredHolds().' expired hold(s) released.');
})->purpose('Cancel unpaid bookings whose hold time ran out');

Schedule::command('bookings:release-holds')->everyMinute();

Artisan::command('sportsmate:admin {email} {--name=Admin} {--password=}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Password');
    $user = User::updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => $password, 'is_admin' => true]);
    $this->info("Admin ready: {$user->email}");
})->purpose('Create or update an admin login');

Artisan::command('sportsmate:import-courts {--file= : Overpass JSON file instead of fetching} {--if-empty : Only when the map has no OSM courts yet}', function (\App\Services\Directory\OsmCourtImporter $importer) {
    if ($this->option('if-empty') && \App\Models\Listing::where('source', 'osm')->exists()) {
        return;
    }
    $file = $this->option('file');
    [$created, $updated, $skipped] = $file
        ? $importer->import(json_decode(file_get_contents($file), true)['elements'] ?? [])
        : $importer->run();
    $this->info("Court map: {$created} added, {$updated} updated, {$skipped} skipped (OpenStreetMap).");
})->purpose('Import sports courts in Sri Lanka from OpenStreetMap into the court map');

// Fill the map soon after the first deploy, then refresh weekly.
Schedule::command('sportsmate:import-courts --if-empty')->hourly()->withoutOverlapping();
Schedule::command('sportsmate:import-courts')->weeklyOn(1, '3:30')->withoutOverlapping();
