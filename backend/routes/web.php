<?php

use App\Http\Controllers\Web\PublicPageController;
use App\Http\Controllers\Web\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/legal/{page}', [PublicPageController::class, 'legal'])
    ->whereIn('page', ['terms', 'privacy', 'payment', 'anti-fraud'])
    ->name('legal');
Route::get('/report-abuse', [PublicPageController::class, 'reportAbuse'])->name('report-abuse');

Route::post('/{code}/continue', [RedirectController::class, 'continue'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:60,1')
    ->name('shortlink.continue');

Route::get('/{code}', [RedirectController::class, 'show'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:120,1')
    ->name('shortlink.show');
