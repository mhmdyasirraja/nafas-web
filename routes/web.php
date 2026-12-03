<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\NotificationSettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/riwayat', [HistoryController::class, 'index'])->name('history');
    Route::get('/riwayat/data', [HistoryController::class, 'data'])->name('history.data');
    Route::view('/pemberitahuan', 'pages.notifications')->name('notifications');
    Route::resource('perangkat', DeviceController::class)
        ->parameters(['perangkat' => 'device'])
        ->names('devices')
        ->only(['index', 'store', 'update', 'destroy']);
    Route::get('/pemberitahuan', [NotificationSettingsController::class, 'index'])->name('notifications');
});

require __DIR__ . '/auth.php';