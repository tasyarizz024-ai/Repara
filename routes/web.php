<?php

declare(strict_types=1);

use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\ActivityFeedController;
use App\Http\Controllers\Admin\AiQuotaController;
use App\Http\Controllers\Admin\AuditReportController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\PermissionChangeRequestController;
use App\Http\Controllers\Admin\ServiceVersionController;
use App\Http\Controllers\Admin\SystemStatusController;
use App\Http\Controllers\Admin\UserStatusController;
use App\Http\Controllers\AiConsultController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PersonalDataExportController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ServiceRequestPrintController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');
Route::view('/docs/api', 'public.api-docs')->name('docs.api');

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/two-factor', 'auth.two-factor')->name('two-factor');
Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
Route::get('/reset-password', [PasswordResetController::class, 'create'])->name('password.reset');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.attempt');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

Route::get('/email/verify/{token}', [EmailVerificationController::class, 'verify'])->name('verification.verify');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('verification.send');

Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::post('/auth/google/confirm-merge', [GoogleAuthController::class, 'confirmMerge'])->name('auth.google.confirm-merge');

Route::middleware(['auth'])->group(function () {
    Route::get('/account/social/google/link', [GoogleAuthController::class, 'link'])->name('account.social.google.link');
    Route::delete('/account/social-identities/{socialIdentity}', [GoogleAuthController::class, 'unlink'])->name('account.social-identities.unlink');
    Route::post('/ai/consult', [AiConsultController::class, 'store'])->name('ai.consult');
    Route::get('/account/login-histories', [AccountSecurityController::class, 'loginHistories'])->name('account.login-histories');
    Route::post('/account/password', [AccountSecurityController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/account/sessions/logout-all', [AccountSecurityController::class, 'logoutAllSessions'])->name('account.sessions.logout-all');
    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');
    Route::get('/account/api-keys', [ApiKeyController::class, 'index'])->name('account.api-keys.index');
    Route::post('/account/api-keys', [ApiKeyController::class, 'store'])->name('account.api-keys.store');
    Route::delete('/account/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('account.api-keys.destroy');
    Route::get('/service-requests/{serviceRequest}/print', [ServiceRequestPrintController::class, 'show'])->name('service-requests.print');
    Route::post('/privacy/consent', [PrivacyController::class, 'recordConsent'])->name('privacy.consent');
    Route::post('/privacy/deletion-request', [PrivacyController::class, 'requestDeletion'])->name('privacy.deletion');
    Route::post('/service-requests/{serviceRequest}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('/activity-feed', [ActivityFeedController::class, 'index'])->name('activity.feed');
    Route::get('/account/personal-data/export', [PersonalDataExportController::class, 'export'])->name('account.personal-data.export');
});

Route::middleware(['auth', 'permission:master.manage'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/ai/quotas', [AiQuotaController::class, 'update'])
        ->middleware('permission:admin.manage_ai_quotas')
        ->name('ai.quotas.update');
    Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('/brands/export', [BrandController::class, 'export'])->name('brands.export');
    Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
    Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
    Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    Route::post('/brands/{id}/restore', [BrandController::class, 'restore'])->name('brands.restore');
    Route::post('/users/{user}/toggle-status', [UserStatusController::class, 'toggle'])->name('users.toggle-status');
    Route::get('/services/{service}/versions', [ServiceVersionController::class, 'index'])->name('services.versions.index');
    Route::post('/services/{service}/versions/{masterVersion}/restore', [ServiceVersionController::class, 'restore'])
        ->name('services.versions.restore');
    Route::post('/permission-requests', [PermissionChangeRequestController::class, 'store'])
        ->name('permission-requests.store');
    Route::post('/permission-requests/{permissionChangeRequest}/review', [PermissionChangeRequestController::class, 'review'])
        ->name('permission-requests.review');
    Route::get('/audit-logs', [AuditReportController::class, 'index'])
        ->middleware('permission:admin.view_audit')
        ->name('audit-logs.index');
    Route::get('/audit-logs/verify-chain', [AuditReportController::class, 'verifyChain'])
        ->middleware('permission:admin.view_audit')
        ->name('audit-logs.verify-chain');
    Route::get('/system-status', [SystemStatusController::class, 'show'])
        ->middleware('permission:admin.view_audit')
        ->name('system-status');
    Route::get('/system-status', [SystemStatusController::class, 'show'])
        ->middleware('permission:admin.view_audit')
        ->name('system-status');
});

Route::post('/two-factor', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:3,1')->name('password.email');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

if (app()->isLocal()) {
    Route::view('/demo/pelanggan', 'demo.customer-dashboard')->name('demo.customer');
    Route::view('/demo/mitra', 'demo.partner-dashboard')->name('demo.partner');
    Route::view('/demo/admin', 'demo.admin-dashboard')->name('demo.admin');
    Route::view('/ui-kit', 'ui-kit')->name('ui-kit');
}
