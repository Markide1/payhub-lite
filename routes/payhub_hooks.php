<?php

use App\Http\Controllers\Hooks\DarajaHookController;
use App\Http\Controllers\Hooks\PaystackHookController;
use Illuminate\Support\Facades\Route;

// Loaded by PayhubServiceProvider with the "api" middleware group (no sessions, no CSRF).
// Paths avoid the words "mpesa" and "safaricom": Daraja rejects callback URLs that contain them.
Route::post('hooks/paystack/{connectionId}', PaystackHookController::class)->middleware('throttle:payhub-hooks');
Route::post('hooks/daraja/{connectionId}/{token}/stk', DarajaHookController::class)->middleware('throttle:payhub-hooks');
