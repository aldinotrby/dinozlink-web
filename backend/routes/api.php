<?php

use App\Http\Controllers\Api\AbuseReportController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ShortlinkController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/abuse-reports', [AbuseReportController::class, 'store'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware(['active.user'])->group(function (): void {
        Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::get('/dashboard', DashboardController::class);

        Route::get('/shortlinks', [ShortlinkController::class, 'index']);
        Route::post('/shortlinks', [ShortlinkController::class, 'store']);
        Route::get('/shortlinks/{publicId}', [ShortlinkController::class, 'show']);
        Route::patch('/shortlinks/{publicId}', [ShortlinkController::class, 'update']);
        Route::delete('/shortlinks/{publicId}', [ShortlinkController::class, 'destroy']);

        Route::get('/wallet', WalletController::class);
        Route::get('/withdrawals', [WithdrawalController::class, 'index']);
        Route::post('/withdrawals', [WithdrawalController::class, 'store']);
        Route::post('/withdrawals/{publicId}/cancel', [WithdrawalController::class, 'cancel']);

        Route::middleware(['admin'])->prefix('admin')->group(function (): void {
            Route::get('/overview', [AdminController::class, 'overview']);
            Route::get('/users', [AdminController::class, 'users']);
            Route::patch('/users/{publicId}/status', [AdminController::class, 'updateUserStatus']);
            Route::get('/shortlinks', [AdminController::class, 'links']);
            Route::patch('/shortlinks/{publicId}/status', [AdminController::class, 'updateLinkStatus']);
            Route::get('/withdrawals', [AdminController::class, 'withdrawals']);
            Route::patch('/withdrawals/{publicId}', [AdminController::class, 'updateWithdrawal']);
            Route::post('/earnings/confirm', [AdminController::class, 'confirmEarnings']);
            Route::get('/settings', [AdminController::class, 'settings']);
            Route::patch('/settings', [AdminController::class, 'updateSettings']);
            Route::get('/abuse-reports', [AdminController::class, 'abuseReports']);
            Route::patch('/abuse-reports/{publicId}', [AdminController::class, 'updateAbuseReport']);
        });
    });
});
