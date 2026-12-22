<?php

use App\Http\Controllers\Hooks\PaystackHookController;
use Illuminate\Support\Facades\Route;

// Loaded by PayhubServiceProvider with the "api" middleware group (no sessions, no CSRF).
Route::post('hooks/paystack/{connectionId}', PaystackHookController::class)->middleware('throttle:payhub-hooks');
