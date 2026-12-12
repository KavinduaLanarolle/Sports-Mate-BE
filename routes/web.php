<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BookController;
use App\Http\Controllers\Web\DirectoryController;
use App\Http\Controllers\Web\GamesController;
use Illuminate\Support\Facades\Route;

// ---- Player web app ----
Route::get('/', [DirectoryController::class, 'landing'])->name('home');
Route::get('/book', [BookController::class, 'book'])->name('book');
Route::get('/map', [DirectoryController::class, 'map'])->name('map');
Route::get('/owners', [DirectoryController::class, 'owners'])->name('owners');
Route::get('/app', [\App\Http\Controllers\Web\GamesController::class, 'getApp'])->name('get-app');
Route::post('/owners', [DirectoryController::class, 'storeClaim'])->middleware('throttle:5,1')->name('owners.store');
Route::get('/venues/{venue}', [BookController::class, 'venue'])->name('venue');
Route::get('/checkout', [BookController::class, 'checkout'])->name('checkout');

Route::get('/signin', [AuthController::class, 'show'])->name('signin');
Route::get('/login', fn () => redirect()->route('signin'))->name('login');
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/signin/code', [AuthController::class, 'sendCode'])->name('signin.code');
    Route::post('/signin/verify', [AuthController::class, 'verify'])->name('signin.verify');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/owners/join', [\App\Http\Controllers\Web\OwnerController::class, 'join'])->name('owner.join');
    Route::post('/owners/join', [\App\Http\Controllers\Web\OwnerController::class, 'store'])->middleware('throttle:5,1')->name('owner.store');
    Route::get('/owner', [\App\Http\Controllers\Web\OwnerController::class, 'dashboard'])->name('owner.dashboard');
    Route::post('/owner/venues/{venue}/payments', [\App\Http\Controllers\Web\OwnerController::class, 'storePayment'])->middleware('throttle:10,1')->name('owner.payments.store');
    Route::post('/bookings', [BookController::class, 'place'])->name('book.place');
    Route::get('/games', [GamesController::class, 'index'])->name('games.index');
    Route::get('/games/{booking}', [GamesController::class, 'show'])->name('games.show');
    Route::post('/games/{booking}/cancel', [GamesController::class, 'cancel'])->name('games.cancel');
    Route::get('/wallet', [GamesController::class, 'account'])->name('account');
    Route::post('/wallet/profile', [GamesController::class, 'updateAccount'])->name('account.update');
});

// ---- Payments (hosted checkout, used by web and mobile) ----
Route::get('/pay/{order}', [PaymentController::class, 'start'])->name('payments.start');
Route::get('/pay/{order}/return', [PaymentController::class, 'return'])->name('payments.return');
Route::post('/payments/notify/{provider}', [PaymentController::class, 'notify'])->name('payments.notify');
Route::get('/pay/test/{order}', [PaymentController::class, 'fakeShow'])->name('payments.fake.show');
Route::post('/pay/test', [PaymentController::class, 'fakeComplete'])->name('payments.fake.complete');

// ---- Admin ----
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('venues', Admin\VenueController::class)->except('show');
        Route::post('venues/{venue}/courts', [Admin\VenueController::class, 'storeCourt'])->name('courts.store');
        Route::put('venues/{venue}/courts/{court}', [Admin\VenueController::class, 'updateCourt'])->name('courts.update');
        Route::delete('venues/{venue}/courts/{court}', [Admin\VenueController::class, 'destroyCourt'])->name('courts.destroy');
        Route::get('slots', [Admin\SlotController::class, 'index'])->name('slots');
        Route::post('slots', [Admin\SlotController::class, 'store'])->name('slots.store');
        Route::delete('slots/{block}', [Admin\SlotController::class, 'destroy'])->name('slots.destroy');
        Route::get('bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::post('bookings/{booking}/approve', [Admin\BookingController::class, 'approve'])->name('bookings.approve');
        Route::post('bookings/{booking}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('courts', [Admin\ListingController::class, 'index'])->name('listings.index');
        Route::post('courts/import', [Admin\ListingController::class, 'import'])->name('listings.import');
        Route::put('courts/{listing}', [Admin\ListingController::class, 'update'])->name('listings.update');
        Route::get('claims', [Admin\ClaimController::class, 'index'])->name('claims.index');
        Route::put('claims/{claim}', [Admin\ClaimController::class, 'update'])->name('claims.update');
        Route::get('plans', [Admin\PlanPaymentController::class, 'index'])->name('plans.index');
        Route::get('plans/{payment}/receipt', [Admin\PlanPaymentController::class, 'receipt'])->name('plans.receipt');
        Route::put('plans/{payment}', [Admin\PlanPaymentController::class, 'update'])->name('plans.update');
        Route::resource('sports', Admin\SportController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});
