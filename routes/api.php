<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

// Events – public, read-only
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{event}', [EventController::class, 'show']);

// Bookings – rate-limited to 20 requests/minute per IP to protect against abuse
Route::middleware('throttle:20,1')->post('/bookings', [BookingController::class, 'store']);
