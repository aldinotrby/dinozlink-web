<?php

use App\Http\Controllers\Web\PublicPageController;
use App\Http\Controllers\Web\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/legal/{page}', [PublicPageController::class, 'legal'])
    ->whereIn('page', ['terms', 'privacy', 'payment', 'anti-fraud'])
    ->name('legal');
Route::get('/report-abuse', [PublicPageController::class, 'reportAbuse'])->name('report-abuse');

// Pratinjau slot iklan per placement (harus sebelum catch-all {code}).
Route::get('/preview-iklan/{placement}', [PublicPageController::class, 'previewAds'])
    ->whereIn('placement', ['landing', 'article_1', 'article_2', 'article_3', 'final'])
    ->name('ad-preview');

// Alur artikel bertahap: semua transisi POST bertoken berurutan, tidak
// ada URL GET tahap/final yang bisa ditebak untuk melompat.
Route::post('/{code}/lanjut', [RedirectController::class, 'advance'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:60,1')
    ->name('shortlink.advance');

Route::post('/{code}/tujuan', [RedirectController::class, 'destination'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:60,1')
    ->name('shortlink.destination');

// Alias kompatibilitas alur lama: /continue kini berarti "lanjut satu
// tahap" (sama seperti /lanjut), bukan langsung ke tujuan.
Route::post('/{code}/continue', [RedirectController::class, 'advance'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:60,1')
    ->name('shortlink.continue');

Route::get('/{code}', [RedirectController::class, 'show'])
    ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
    ->middleware('throttle:120,1')
    ->name('shortlink.show');
