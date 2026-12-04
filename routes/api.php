<?php

use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/cars', [CarController::class, 'index']);
    Route::get('/cars/{id}', [CarController::class, 'show'])->whereNumber('id');
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/settings/public', [SettingController::class, 'publicInfo']);
});
