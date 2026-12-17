<?php

use App\Http\Controllers\Api\ReadingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/readings', ReadingController::class)
        ->middleware('device.auth')
        ->name('api.readings.store');
});