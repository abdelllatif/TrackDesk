<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SessionTrackingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Session Management API Routes (no CSRF protection)
Route::prefix('sessions')->group(function () {
    Route::post('/start', [SessionTrackingController::class, 'startSession']);
    Route::post('/heartbeat', [SessionTrackingController::class, 'heartbeat']);
    Route::post('/finalize', [SessionTrackingController::class, 'finalizeSession']);
    Route::post('/finalize-all', [SessionTrackingController::class, 'finalizeAllActiveSessions']);
    Route::get('/active', [SessionTrackingController::class, 'getActiveSession']);
    Route::post('/receive-data', [SessionTrackingController::class, 'receiveTrackingData']);
    Route::post('/sync', [SessionTrackingController::class, 'receiveTrackingData']);
});
