<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::view('/riwayat', 'pages.history')->name('history');
    Route::view('/pemberitahuan', 'pages.notifications')->name('notifications');
    Route::resource('perangkat', DeviceController::class)
        ->parameters(['perangkat' => 'device'])
        ->names('devices')
        ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__ . '/auth.php';