<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AiSummaryController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\SimulatedPaymentWebhookController;
use App\Http\Controllers\Api\V1\SparePartImportController;
use App\Http\Controllers\Api\V2\ServiceRequestController as ServiceRequestV2Controller;
use Illuminate\Support\Facades\Route;

Route::post('/v1/payments/webhook', [SimulatedPaymentWebhookController::class, 'handle'])->name('api.v1.payments.webhook');

Route::middleware(['auth.api', 'throttle:api'])->prefix('v1')->group(function () {
    Route::get('/devices', [DeviceController::class, 'index']);
    Route::post('/service-requests/{serviceRequest}/summary', [AiSummaryController::class, 'store']);
    Route::post('/service-requests/{serviceRequest}/summary-feedback', [AiSummaryController::class, 'feedback']);
    Route::get('/service-requests', [ServiceRequestController::class, 'index']);
    Route::post('/service-requests', [ServiceRequestController::class, 'store']);
    Route::get('/service-requests/{serviceRequest}', [ServiceRequestController::class, 'show']);
    Route::post('/spare-parts/import', [SparePartImportController::class, 'store'])
        ->middleware('permission:inventory.manage');
    Route::middleware('permission:reports.view')->prefix('reports')->group(function (): void {
        Route::get('/service-requests', [ReportController::class, 'serviceRequests']);
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
        Route::get('/period-comparison', [ReportController::class, 'periodComparison']);
        Route::get('/window-trends', [ReportController::class, 'windowTrends']);
        Route::get('/export', [ReportController::class, 'exportCsv']);
        Route::get('/crosstab', [ReportController::class, 'crosstab']);
        Route::get('/filter', [ReportController::class, 'dynamicFilter']);
    });
});

Route::middleware(['auth.api', 'throttle:api'])->prefix('v2')->group(function () {
    Route::get('/service-requests/{serviceRequest}', [ServiceRequestV2Controller::class, 'show']);
});
