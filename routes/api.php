<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\TravelRequestController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// System endpoints (public - no authentication required)
Route::get('/health', [SystemController::class, 'health']);

// API versioning
Route::prefix('v1')->group(function () {

    // Authentication routes (public)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        // Protected auth routes
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        });
    });

    // Protected API routes
    Route::middleware('auth:sanctum')->group(function () {

        // Cancellation policies endpoint
        Route::get('/travel-requests/cancellation-policies', [TravelRequestController::class, 'getCancellationPolicies']);

        // Travel Requests endpoints
        Route::apiResource('travel-requests', TravelRequestController::class);

        // Additional travel request actions
        Route::prefix('travel-requests/{id}')->group(function () {
            Route::patch('/approve', [TravelRequestController::class, 'approve'])
                ->middleware('can:approve-travel-requests');
            Route::patch('/cancel', [TravelRequestController::class, 'cancel']);
        });

        // Statistics endpoints
        Route::get('/dashboard/stats', [TravelRequestController::class, 'getStatistics']);

        // Cancellation policies endpoint
        Route::get('/travel-requests/cancellation-policies', [TravelRequestController::class, 'getCancellationPolicies']);

        // User Management endpoints (admin only)
        Route::prefix('users')->middleware('can:manage-users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::patch('/{user}/role', [UserController::class, 'updateRole']);
        });
    });
});

