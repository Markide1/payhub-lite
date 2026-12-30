<?php

use Illuminate\Support\Facades\Route;

// Public pages. Each one uses the shared header and footer in resources/views/site/layout.blade.php.
Route::view('/', 'site.home')->name('home');
Route::view('/privacy', 'site.privacy')->name('privacy');
Route::view('/terms', 'site.terms')->name('terms');
