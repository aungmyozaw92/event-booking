<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });
    });

    Route::get('events', [EventController::class, 'index']);
    Route::get('events/{event}', [EventController::class, 'show']);

    Route::middleware(['auth:sanctum', 'role:organizer,admin'])->group(function () {
        Route::post('events', [EventController::class, 'store']);
        Route::put('events/{event}', [EventController::class, 'update']);
        Route::delete('events/{event}', [EventController::class, 'destroy']);
        Route::post('events/{event}/tickets', [TicketController::class, 'store']);
        Route::put('tickets/{ticket}', [TicketController::class, 'update']);
        Route::delete('tickets/{ticket}', [TicketController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('admin/overview', fn () => response()->json(['message' => 'Admin access granted']));
    });

    Route::middleware(['auth:sanctum', 'role:organizer'])->group(function () {
        Route::get('organizer/overview', fn () => response()->json(['message' => 'Organizer access granted']));
    });

    Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
        Route::get('customer/overview', fn () => response()->json(['message' => 'Customer access granted']));
        Route::post('tickets/{ticket}/bookings', [BookingController::class, 'store'])->middleware('prevent.double.booking');
        Route::get('bookings', [BookingController::class, 'index']);
        Route::put('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::post('bookings/{booking}/payment', [PaymentController::class, 'store']);
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
    });
});


