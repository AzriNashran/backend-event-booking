<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\AuthController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

// Public routes
Route::get('/events', [EventController::class, 'index']);
Route::post('/register', [RegistrationController::class, 'store']);
Route::get('/check-registration', [RegistrationController::class, 'check']);

// Admin authentication routes (public)
Route::post('/admin/login', [AuthController::class, 'login']);

// Admin routes (protected with Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/admin/logout', [AuthController::class, 'logout']);
    Route::get('/admin/me', [AuthController::class, 'me']);
    Route::post('/admin/events', [EventController::class, 'store']);
    Route::delete('/admin/events/{id}', [EventController::class, 'destroy']);
    Route::get('/admin/events/{id}/registrations', [RegistrationController::class, 'getEventRegistrations']);
});