<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DirectoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('sports', [CatalogController::class, 'sports']);
    Route::get('venues', [CatalogController::class, 'venues']);
    Route::get('venues/{venue}', [CatalogController::class, 'venue']);
    Route::get('venues/{venue}/availability', [CatalogController::class, 'availability']);
    Route::get('venues/{venue}/week', [CatalogController::class, 'week']);
    Route::post('bookings/quote', [BookingController::class, 'quote']);
    Route::get('map', [DirectoryController::class, 'map']);
    Route::post('claims', [DirectoryController::class, 'claim'])->middleware('throttle:5,1');

    Route::middleware('throttle:6,1')->group(function () {
        Route::post('auth/code', [AuthController::class, 'sendCode']);
        Route::post('auth/verify', [AuthController::class, 'verify']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::patch('me', [AuthController::class, 'update']);
        Route::get('me/wallet', [AuthController::class, 'wallet']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('bookings', [BookingController::class, 'index']);
        Route::post('bookings', [BookingController::class, 'store']);
        Route::get('bookings/{booking}', [BookingController::class, 'show']);
        Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    });
});
