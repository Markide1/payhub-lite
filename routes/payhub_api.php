<?php

use App\Http\Controllers\Api\PaymentController;
use App\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;

// Loaded by PayhubServiceProvider under /api/v1 with the "api" middleware group.
Route::middleware([AuthenticateApiKey::class.':payments:write', 'throttle:payhub-api'])->group(function () {
    Route::post('payments', [PaymentController::class, 'store']);
    Route::post('payments/{id}/cancel', [PaymentController::class, 'cancel']);
});

Route::middleware([AuthenticateApiKey::class.':payments:read', 'throttle:payhub-api'])->group(function () {
    Route::get('payments', [PaymentController::class, 'index']);
    Route::get('payments/{id}', [PaymentController::class, 'show']);
});
