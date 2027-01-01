<?php

use App\Http\Controllers\Api\AbuseReportController;
use App\Http\Controllers\Api\AdminAdSlotController;
use App\Http\Controllers\Api\AdminArticleController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminReconciliationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminHelpChannelController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HelpController;
use App\Http\Controllers\Api\ShortlinkController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/security-config', [AuthController::class, 'securityConfig']);
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/auth/google', [AuthController::class, 'googleLogin'])->middleware('throttle:10,1');
Route::post('/auth/two-factor-challenge', [AuthController::class, 'twoFactorChallenge'])->middleware('throttle:5,1');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('verification.verify');
Route::post('/abuse-reports', [AbuseReportController::class, 'store'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware(['active.user'])->group(function (): void {
        Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/email/verification-notification', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:5,1');
        Route::post('/auth/email/verify-otp', [AuthController::class, 'verifyEmailOtp'])
            ->middleware('throttle:10,1');
        Route::post('/auth/two-factor/enroll', [AuthController::class, 'enrollTwoFactor'])->middleware('throttle:10,1');
        Route::post('/auth/two-factor/confirm', [AuthController::class, 'confirmTwoFactor'])->middleware('throttle:10,1');
        Route::post('/auth/two-factor/recovery-codes', [AuthController::class, 'regenerateRecoveryCodes'])->middleware('throttle:10,1');
        Route::delete('/auth/two-factor', [AuthController::class, 'disableTwoFactor'])->middleware('throttle:10,1');

        Route::middleware(['verified.when-required'])->group(function (): void {
            // Fitur member: admin adalah akun kontrol platform, bukan publisher.
            Route::middleware(['member'])->group(function (): void {
                Route::get('/dashboard', DashboardController::class);

                Route::get('/shortlinks', [ShortlinkController::class, 'index']);
                Route::post('/shortlinks', [ShortlinkController::class, 'store']);
                Route::get('/shortlinks/{publicId}', [ShortlinkController::class, 'show']);
                Route::patch('/shortlinks/{publicId}', [ShortlinkController::class, 'update']);
                Route::delete('/shortlinks/{publicId}', [ShortlinkController::class, 'destroy']);

                Route::get('/help', HelpController::class);
                Route::get('/wallet', WalletController::class);
                Route::get('/withdrawals', [WithdrawalController::class, 'index']);
                Route::post('/withdrawals', [WithdrawalController::class, 'store']);
                Route::post('/withdrawals/{publicId}/cancel', [WithdrawalController::class, 'cancel']);
            });

            Route::middleware(['admin', 'admin.two-factor'])->prefix('admin')->group(function (): void {
                Route::get('/overview', [AdminController::class, 'overview']);
                Route::get('/users', [AdminController::class, 'users']);
                Route::get('/users/{publicId}', [AdminController::class, 'userDetail']);
                Route::patch('/users/{publicId}/status', [AdminController::class, 'updateUserStatus']);
                Route::post('/users/{publicId}/verify-email', [AdminController::class, 'verifyUserEmail']);
                Route::post('/users/{publicId}/send-password-reset', [AdminController::class, 'sendUserPasswordReset']);
                Route::get('/earnings', [AdminController::class, 'earnings']);
                Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
                Route::get('/ad-slots', [AdminAdSlotController::class, 'index']);
                Route::post('/ad-slots', [AdminAdSlotController::class, 'store']);
                Route::post('/ad-slots/preset', [AdminAdSlotController::class, 'preset']);
                Route::patch('/ad-slots/{publicId}', [AdminAdSlotController::class, 'update']);
                Route::delete('/ad-slots/{publicId}', [AdminAdSlotController::class, 'destroy']);
                Route::get('/help-channels', [AdminHelpChannelController::class, 'index']);
                Route::post('/help-channels', [AdminHelpChannelController::class, 'store']);
                Route::post('/help-channels/reorder', [AdminHelpChannelController::class, 'reorder']);
                Route::patch('/help-channels/{publicId}', [AdminHelpChannelController::class, 'update']);
                Route::delete('/help-channels/{publicId}', [AdminHelpChannelController::class, 'destroy']);
                Route::patch('/help/content', [AdminHelpChannelController::class, 'updateContent']);
                Route::get('/articles', [AdminArticleController::class, 'index']);
                Route::patch('/articles/{publicId}', [AdminArticleController::class, 'update']);
                Route::post('/articles/{publicId}/cover', [AdminArticleController::class, 'uploadCover']);
                Route::delete('/articles/{publicId}/cover', [AdminArticleController::class, 'deleteCover']);
                Route::get('/shortlinks', [AdminController::class, 'links']);
                Route::patch('/shortlinks/{publicId}/status', [AdminController::class, 'updateLinkStatus']);
                Route::get('/withdrawals', [AdminController::class, 'withdrawals']);
                Route::patch('/withdrawals/{publicId}', [AdminController::class, 'updateWithdrawal']);
                Route::post('/earnings/confirm', [AdminController::class, 'confirmEarnings']);
                Route::get('/reconciliation', [AdminReconciliationController::class, 'index']);
                Route::post('/reconciliation/reports', [AdminReconciliationController::class, 'storeReport']);
                Route::post('/reconciliation/reports/import', [AdminReconciliationController::class, 'importReports']);
                Route::post('/reconciliation/process', [AdminReconciliationController::class, 'process']);
                Route::post('/reconciliation/{publicId}/reverse', [AdminReconciliationController::class, 'reverse']);
                Route::patch('/reconciliation/credentials', [AdminReconciliationController::class, 'updateCredentials']);
                Route::post('/reconciliation/payouts', [AdminReconciliationController::class, 'storePayout']);
                Route::patch('/reconciliation/payouts/{publicId}', [AdminReconciliationController::class, 'updatePayout']);
                Route::delete('/reconciliation/payouts/{publicId}', [AdminReconciliationController::class, 'destroyPayout']);
                Route::get('/settings', [AdminController::class, 'settings']);
                Route::patch('/settings', [AdminController::class, 'updateSettings']);
                Route::get('/abuse-reports', [AdminController::class, 'abuseReports']);
                Route::patch('/abuse-reports/{publicId}', [AdminController::class, 'updateAbuseReport']);
            });
        });
    });
});
