<?php

use App\Http\Controllers\Pay\PayController;
use Illuminate\Support\Facades\Route;

// Loaded by PayhubServiceProvider with the "web" middleware group (sessions and CSRF on).
Route::middleware('throttle:60,1')->group(function () {
    Route::get('pay/{publicId}', [PayController::class, 'show']);
    Route::get('pay/{publicId}/status', [PayController::class, 'status']);
    Route::get('pay/{publicId}/return', [PayController::class, 'returned']);
});
Route::post('pay/{publicId}/checkout', [PayController::class, 'checkout'])->middleware('throttle:10,1');
