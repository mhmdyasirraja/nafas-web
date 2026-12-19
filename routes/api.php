<?php

use App\Http\Controllers\Api\ReadingController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ThrottleDeviceReadings;

Route::prefix('v1')->group(function () {
    Route::post('/readings', ReadingController::class)
        ->middleware(['throttle:device-ip', 'device.auth', ThrottleDeviceReadings::class])
        ->name('api.readings.store');
});