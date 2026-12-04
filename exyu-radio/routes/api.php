<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
| Public REST API v1 (read-only) + token protected endpoints (Laravel Sanctum).
| Tokens are created in Admin → Sistem → API tokeni.
*/
// Licence API (Licensing Manager on the issuer installation). Brute force: throttle + failure lockout in Issuer.
Route::post('license/{action}', [Api\LicenseController::class, 'handle'])->whereIn('action', ['activate', 'check', 'release'])
    ->middleware('throttle:license')->name('api.license');

Route::prefix('v1')->name('api.')->group(function () {
    Route::middleware('throttle:nowplaying')->get('now-playing', [Api\RadioController::class, 'nowPlaying'])->name('now-playing');
    Route::middleware('throttle:api')->group(function () {
        Route::get('history', [Api\RadioController::class, 'history'])->name('history');
        Route::get('articles', [Api\ContentController::class, 'articles'])->name('articles');
        Route::get('articles/{id}', [Api\ContentController::class, 'article'])->name('article');
        Route::get('chart', [Api\ContentController::class, 'chart'])->name('chart');
        Route::get('messages', [Api\ContentController::class, 'messages'])->name('messages');
        Route::get('tracks', [Api\ContentController::class, 'tracks'])->name('tracks');
        Route::get('song-of-the-day', [Api\HistoryController::class, 'songOfDay'])->name('song-of-day')->middleware('module:retro_features');
        Route::get('on-this-day', [Api\HistoryController::class, 'onThisDay'])->name('on-this-day')->middleware('module:retro_features');
        Route::get('events', [Api\HistoryController::class, 'events'])->name('events')->middleware('module:encyclopedia');
    });

    // Radio automation software pushes "now playing / next" here (Bearer automation token).
    Route::post('automation/now-playing', [Api\RadioController::class, 'automation'])->middleware('throttle:60,1')->name('automation');

    // Music request queue for automation software (pull + acknowledge). Bearer automation token.
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('automation/requests', [Api\AutomationRequestController::class, 'index'])->name('automation.requests');
        Route::post('automation/requests/{id}/ack', [Api\AutomationRequestController::class, 'ack'])->whereNumber('id')->name('automation.requests.ack');
        Route::get('automation/liquidsoap/next', [Api\LiquidsoapController::class, 'next'])->name('automation.liquidsoap');
        Route::get('automation/schedule', Api\AutomationScheduleController::class)->name('automation.schedule')->middleware('module:automation');
    });

    // Authenticated (Sanctum personal access tokens with abilities).
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('me', [Api\ManageController::class, 'me']);
        Route::get('moderation/pending', [Api\ManageController::class, 'pending']);
        Route::post('moderation/{type}/{id}', [Api\ManageController::class, 'moderate'])->where('type', 'messages|requests');
    });
});
