<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/dashboard/data', [DashboardController::class, 'data'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.data');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/riwayat', [HistoryController::class, 'index'])->name('history');
    Route::get('/riwayat/data', [HistoryController::class, 'data'])->name('history.data');
    Route::resource('perangkat', DeviceController::class)
        ->parameters(['perangkat' => 'device'])
        ->names('devices')
        ->only(['index', 'store', 'update', 'destroy']);
    Route::get('/pemberitahuan', [NotificationSettingsController::class, 'index'])->name('notifications');
    Route::patch('/pemberitahuan/{device}', [NotificationSettingsController::class, 'update'])
        ->name('notifications.update');
});

require __DIR__ . '/auth.php';