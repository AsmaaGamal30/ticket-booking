<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/events/{event}/bookings', [BookingController::class, 'store'])
    ->middleware('auth:sanctum')
    ->name('events.bookings.store');

Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])
    ->middleware('auth:sanctum')
    ->name('bookings.destroy');

Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])
    ->middleware('auth:sanctum')
    ->name('bookings.payments.store');
