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

// Ingestion API Routes
Route::prefix('tracking')->group(function () {
    Route::post('/sync', [\App\Http\Controllers\TrackingIngestionController::class, 'sync']);
    Route::post('/app-foreground-session', [\App\Http\Controllers\TrackingIngestionController::class, 'appForegroundSession']);
    Route::post('/browser-navigation', [\App\Http\Controllers\TrackingIngestionController::class, 'browserNavigation']);
    Route::post('/file-activity', [\App\Http\Controllers\TrackingIngestionController::class, 'fileActivity']);
    Route::post('/live-apps-snapshot', [\App\Http\Controllers\TrackingIngestionController::class, 'liveAppsSnapshot']);
    Route::post('/browser-domain-stats', [\App\Http\Controllers\TrackingIngestionController::class, 'browserDomainStats']);
    Route::post('/daily-stats', [\App\Http\Controllers\TrackingIngestionController::class, 'dailyStats']);
});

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
