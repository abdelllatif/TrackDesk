<?php

use App\Http\Controllers\AgencyAuthController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\RealTimeTrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('tracking.index');
});
Route::get('/agents', function () {
    return view('agents');
});

Route::prefix('agency')->group(function () {
    Route::post('/register', [AgencyAuthController::class, 'register'])->name('agency.register');
    Route::post('/login', [AgencyAuthController::class, 'login'])->name('agency.login');
    Route::post('/logout', [AgencyAuthController::class, 'logout'])
        ->middleware('auth:agency')
        ->name('agency.logout');
});

// Tracking System Routes
Route::prefix('tracking')->group(function () {
    Route::get('/', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/applications', [TrackingController::class, 'applications'])->name('tracking.applications');
    Route::get('/windows', [TrackingController::class, 'windows'])->name('tracking.windows');
    Route::get('/browsers', [TrackingController::class, 'browsers'])->name('tracking.browsers');
    Route::get('/files', [TrackingController::class, 'files'])->name('tracking.files');
    Route::get('/realtime', [RealTimeTrackingController::class, 'index'])->name('tracking.realtime');
    Route::get('/agents-realtime', [TrackingController::class, 'agentsRealtime'])->name('tracking.agents-realtime');
    Route::get('/daily-usage', [RealTimeTrackingController::class, 'dailyUsage'])->name('tracking.daily-usage');
});

// Real-time Tracking API Routes
Route::prefix('api/tracking')->group(function () {
    Route::get('/all', [RealTimeTrackingController::class, 'fetchAllTrackingData']);
    Route::post('/sync', [RealTimeTrackingController::class, 'sync']);
    Route::get('/snapshot', [RealTimeTrackingController::class, 'fetchSnapshot']);
    Route::get('/health', [RealTimeTrackingController::class, 'fetchHealth']);
    Route::get('/foreground', [RealTimeTrackingController::class, 'fetchForeground']);
    Route::get('/windows', [RealTimeTrackingController::class, 'fetchWindows']);
    Route::get('/browser-sessions', [RealTimeTrackingController::class, 'fetchBrowserSessions']);
    Route::get('/apps-history', [RealTimeTrackingController::class, 'fetchAppsHistory']);
    Route::get('/app-foreground-sessions', [RealTimeTrackingController::class, 'fetchAppForegroundSessions']);
    Route::get('/browser-visits', [RealTimeTrackingController::class, 'fetchBrowserVisits']);
    Route::get('/browser-domain-stats', [RealTimeTrackingController::class, 'fetchBrowserDomainStats']);
    Route::get('/file-history', [RealTimeTrackingController::class, 'fetchFileHistory']);
    Route::post('/save-daily-usage', [RealTimeTrackingController::class, 'saveDailyUsage']);
    Route::get('/daily-usage-history', [RealTimeTrackingController::class, 'getDailyUsageHistory']);
    Route::post('/broadcast', [RealTimeTrackingController::class, 'broadcastUpdate']);
});
