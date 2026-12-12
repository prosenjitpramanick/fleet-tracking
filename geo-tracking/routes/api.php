<?php

use App\Http\Controllers\AdminHealthController;
use App\Http\Controllers\TransmitterController;
use Illuminate\Support\Facades\Route;

Route::get('/internal/replica-health', [AdminHealthController::class, 'replicaProbe'])
    ->name('api.internal.replica-health');

Route::prefix('trips')->group(function () {
    Route::post('/start', [TransmitterController::class, 'start'])->name('api.trips.start');
    Route::post('/{trip}/ping', [TransmitterController::class, 'ping'])->name('api.trips.ping');
    Route::post('/{trip}/pause', [TransmitterController::class, 'pause'])->name('api.trips.pause');
    Route::post('/{trip}/stop', [TransmitterController::class, 'stop'])->name('api.trips.stop');
});
