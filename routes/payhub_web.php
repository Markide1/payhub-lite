<?php

use App\Http\Controllers\Invite\InviteController;
use App\Http\Controllers\Pay\ClaimController;
use App\Http\Controllers\Pay\PayController;
use App\Http\Controllers\Pay\StkController;
use Illuminate\Support\Facades\Route;

// Loaded by PayhubServiceProvider with the "web" middleware group (sessions and CSRF on).
Route::middleware('throttle:60,1')->group(function () {
    Route::get('pay/{publicId}', [PayController::class, 'show']);
    Route::get('pay/{publicId}/status', [PayController::class, 'status']);
    Route::get('pay/{publicId}/return', [PayController::class, 'returned']);
});
Route::post('pay/{publicId}/checkout', [PayController::class, 'checkout'])->middleware('throttle:10,1');
// Prompts and claims are abusable (SMS-style harassment, guessing receipt codes): per-minute and per-hour limits.
Route::post('pay/{publicId}/stk', StkController::class)->middleware(['throttle:10,1', 'throttle:20,60']);
Route::post('pay/{publicId}/claim', ClaimController::class)->middleware(['throttle:10,1', 'throttle:20,60']);

// Invitations. Unauthenticated by design: the random single-use token in the link is the credential.
Route::get('invite/{token}', [InviteController::class, 'show'])
    ->name('invitations.show')->middleware('throttle:20,1');
Route::post('invite/{token}', [InviteController::class, 'accept'])
    ->name('invitations.accept')->middleware('throttle:10,1');
