<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminFleetController;
use App\Http\Controllers\AdminHealthController;
use App\Http\Controllers\DriverAuthController;
use App\Http\Controllers\TransmitterController;
use Illuminate\Support\Facades\Route;

// Page 1: Public Home Page (Dash-Cam & GPS Transmitter)
Route::get('/', [TransmitterController::class, 'index'])->name('home');

// Driver Authentication (Required for initiating/receiving Fleet Peer Calls)
Route::get('/driver/login', [DriverAuthController::class, 'showLogin'])->name('driver.login');
Route::post('/driver/login', [DriverAuthController::class, 'login'])->name('driver.login.submit');
Route::get('/driver/register', [DriverAuthController::class, 'showRegister'])->name('driver.register');
Route::post('/driver/register', [DriverAuthController::class, 'register'])->name('driver.register.submit');
Route::post('/driver/logout', [DriverAuthController::class, 'logout'])->name('driver.logout');

// Admin Authentication
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Page 2: Password-Protected Admin Fleet Console
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminFleetController::class, 'index'])->name('dashboard');
    Route::get('/api/fleet', [AdminFleetController::class, 'fleet'])->name('api.fleet');
    Route::get('/api/trips/{trip}', [AdminFleetController::class, 'tripTrace'])->name('api.trip');
    Route::post('/api/trips/{trip}/finish', [AdminFleetController::class, 'markFinished'])->name('api.trip.finish');
    Route::delete('/api/trips/{trip}', [AdminFleetController::class, 'destroy'])->name('api.trip.delete');

    // System Infrastructure Health Monitoring (Nginx, MySQL, App Replicas)
    Route::get('/health', [AdminHealthController::class, 'index'])->name('health');
    Route::get('/api/health', [AdminHealthController::class, 'status'])->name('api.health');
});
