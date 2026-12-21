<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\OpsRelayController;
use App\Http\Controllers\Api\PredictionSyncController;
use Illuminate\Support\Facades\Route;

// The only inbound write path from the algorithm side. Everything else this
// app does is read-only display (see routes/web.php). Guarded by a shared
// secret, not a user session — see app/Http/Middleware/VerifySyncKey.php.
Route::post('/sync/predictions', [PredictionSyncController::class, 'store'])
    ->middleware('verify.sync-key')
    ->name('api.sync.predictions');

// One-time maintenance action — see PredictionSyncController::fixKickoffTimezone.
Route::post('/sync/fix-kickoff-timezone', [PredictionSyncController::class, 'fixKickoffTimezone'])
    ->middleware('verify.sync-key')
    ->name('api.sync.fix-kickoff-timezone');

// First-party page/section tracking — called from public/js/analytics.js on
// every page load and periodically while the page stays open. Throttled per
// IP since these are public, unauthenticated endpoints.
Route::post('/track/view', [AnalyticsController::class, 'view'])
    ->middleware('throttle:120,1')
    ->name('api.track.view');
Route::post('/track/flush', [AnalyticsController::class, 'flush'])
    ->middleware('throttle:120,1')
    ->name('api.track.flush');

// Relay to the Operator worker for the owner's PC (its connection can't reach
// workers.dev). Three fixed paths; the worker checks the Bearer secret.
Route::post('/ops-relay/{path}', OpsRelayController::class)->whereIn('path', ['queue', 'done'])->middleware('throttle:60,1');
Route::get('/ops-relay/{path}', OpsRelayController::class)->whereIn('path', ['approved'])->middleware('throttle:60,1');
