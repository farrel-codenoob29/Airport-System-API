<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\FlightController as UserFlightController;
use App\Http\Controllers\Admin\AirportController;
use App\Http\Controllers\Admin\FlightController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Api\AuthController;

// KHUSUS AUTHENTIKASI
Route::controller(AuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::post('/register', 'register');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', 'logout');
        Route::get('/me', 'me');
    });
});

// KHUSUS YG SUDAH TERAUNTENTIKASI
Route::middleware(['auth:sanctum'])->group(function () {

    // ADMIN AIRPORT, PENERBANGAN, BOOKING
    Route::prefix('admin')->middleware('role:admin_bandara|admin_penerbangan|admin_booking')->group(function () {
        Route::controller(AirportController::class)->prefix('airports')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
            Route::post('/', 'store')->middleware('check.ownership');
            Route::put('/{id}', 'update')->middleware('check.ownership');
            Route::delete('/{id}', 'destroy')->middleware('check.ownership');
        });

        Route::controller(FlightController::class)->prefix('flights')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
            Route::post('/', 'store')->middleware('check.ownership');
            Route::put('/{id}', 'update')->middleware('check.ownership');
            Route::delete('/{id}', 'destroy')->middleware('check.ownership');
        });

        Route::controller(BookingController::class)->prefix('bookings')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
            Route::put('/{booking}/status', 'updateStatus')->middleware('check.booking.permission');
            Route::delete('/{id}', 'destroy')->middleware('check.booking.permission');
        });
    });

    // KHUSUS USER
    Route::prefix('user')->middleware( 'role:user')->group(function () {
        Route::controller(UserBookingController::class)->prefix('bookings')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
            Route::post('/', 'store');
            Route::delete('/{booking}', 'destroy');
        });

        Route::controller(UserFlightController::class)->prefix('flights')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
        });
    });
});
