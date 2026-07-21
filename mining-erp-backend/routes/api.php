<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OperationalShiftController;
use App\Http\Controllers\Api\OperationsProductivityReportingController;
use App\Http\Controllers\Api\OperationsReportingController;
use App\Http\Controllers\Api\ShiftCatalogAdminController;
use App\Http\Controllers\Api\ShiftCatalogController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\ShiftValidationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'mining-erp-backend',
    ]));

    Route::middleware('throttle:login')->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/preferences', [AuthController::class, 'updatePreferences']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/admin/ping', [AdminController::class, 'ping'])
            ->middleware('permission:system.admin');
        Route::prefix('/admin/shift-catalogs')
            ->middleware('permission:operations.catalogs.manage')
            ->group(function (): void {
                Route::get('/', [ShiftCatalogAdminController::class, 'index']);
                Route::post('/fronts', [ShiftCatalogAdminController::class, 'storeFront']);
                Route::put('/fronts/{front:code}', [ShiftCatalogAdminController::class, 'updateFront']);
                Route::delete('/fronts/{front:code}', [ShiftCatalogAdminController::class, 'destroyFront']);
                Route::post('/crews', [ShiftCatalogAdminController::class, 'storeCrew']);
                Route::put('/crews/{crew:code}', [ShiftCatalogAdminController::class, 'updateCrew']);
                Route::delete('/crews/{crew:code}', [ShiftCatalogAdminController::class, 'destroyCrew']);
                Route::post('/incident-categories', [ShiftCatalogAdminController::class, 'storeIncidentCategory']);
                Route::put('/incident-categories/{incidentCategory:code}', [ShiftCatalogAdminController::class, 'updateIncidentCategory']);
                Route::delete('/incident-categories/{incidentCategory:code}', [ShiftCatalogAdminController::class, 'destroyIncidentCategory']);
            });
        Route::get('/shift-catalogs', [ShiftCatalogController::class, 'index'])
            ->middleware('permission:shift.capture.view');
        Route::get('/reporting/operations', OperationsReportingController::class)
            ->middleware('permission:shift.capture.view');
        Route::get('/reporting/operations/productivity', OperationsProductivityReportingController::class)
            ->middleware('permission:shift.capture.view');
        Route::get('/shifts', [ShiftController::class, 'index'])
            ->middleware('permission:shift.capture.view');
        Route::post('/shifts', [ShiftController::class, 'store'])
            ->middleware('permission:shift.capture.create');
        Route::post('/shift-operations/start', [OperationalShiftController::class, 'start'])
            ->middleware('permission:shift.capture.create');
        Route::get('/shifts/{shift}', [ShiftController::class, 'show'])
            ->middleware('permission:shift.capture.view');
        Route::post('/shifts/{shift}/incidents', [ShiftController::class, 'storeIncident'])
            ->middleware('permission:shift.capture.incident');
        Route::post('/shifts/{shift}/evidences', [ShiftController::class, 'storeEvidence'])
            ->middleware('permission:shift.capture.evidence');
        Route::get('/shifts/{shift}/evidences/{evidence}/download', [ShiftController::class, 'downloadEvidence'])
            ->middleware('permission:shift.capture.evidence');
        Route::put('/shifts/{shift}/evidences/{evidence}', [ShiftController::class, 'relinkEvidence'])
            ->middleware('permission:shift.capture.evidence');
        Route::post('/shifts/{shift}/productions', [ShiftController::class, 'storeProduction'])
            ->middleware('permission:shift.capture.production');
        Route::post('/shifts/{shift}/blasting-report', [ShiftController::class, 'storeBlastingReport'])
            ->middleware('permission:shift.capture.production');
        Route::post('/shifts/{shift}/haulage-records', [ShiftController::class, 'storeHaulageRecord'])
            ->middleware('permission:shift.capture.production');
        Route::post('/shifts/{shift}/segments/{segment}/close', [ShiftController::class, 'closeSegment'])
            ->middleware('permission:shift.capture.close');
        Route::post('/shifts/{shift}/close', [ShiftController::class, 'close'])
            ->middleware('permission:shift.capture.close');
        Route::get('/shifts/{shift}/validation', [ShiftValidationController::class, 'show'])
            ->middleware('permission:shift.validation.review');
        Route::put('/shifts/{shift}/validation', [ShiftValidationController::class, 'upsert'])
            ->middleware('permission:shift.validation.review');
    });
});
