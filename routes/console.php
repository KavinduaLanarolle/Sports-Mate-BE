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
