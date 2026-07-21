<?php

use App\Filament\Pages\AuditTrail;
use App\Filament\Pages\ConflictMonitor;
use App\Filament\Pages\OperationsReporting;
use App\Filament\Pages\SecurityCenter;
use App\Filament\Pages\SystemLogBoard;
use App\Filament\Pages\ValidationBoard;
use App\Filament\Resources\ShiftFronts\ShiftFrontResource;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Http\Controllers\Web\AuditConsoleController;
use App\Http\Controllers\Web\CatalogConsoleController;
use App\Http\Controllers\Web\ConflictConsoleController;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\PayrollAcknowledgementController;
use App\Http\Controllers\Web\ReportingConsoleController;
use App\Http\Controllers\Web\ShiftCaptureController;
use App\Http\Controllers\Web\ValidationReviewController;
use App\Modules\Operations\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin')->name('dashboard.index');
Route::get('/operations/shifts', fn () => redirect(ShiftResource::getUrl('index', panel: 'admin')))->name('operations.shifts.index');
Route::get('/operations/shifts/{shift}', fn (Shift $shift) => redirect(ShiftResource::getUrl('view', ['record' => $shift], panel: 'admin')))->name('operations.shifts.show');
Route::get('/operations/validation', fn () => redirect(ValidationBoard::getUrl(request()->query(), panel: 'admin')))->name('operations.validation.index');
Route::get('/operations/conflicts', fn () => redirect(ConflictMonitor::getUrl(request()->query(), panel: 'admin')))->name('operations.conflicts.index');
Route::get('/operations/audit', fn () => redirect(AuditTrail::getUrl(request()->query(), panel: 'admin')))->name('operations.audit.index');
Route::get('/operations/catalogs', fn () => redirect(ShiftFrontResource::getUrl('index', panel: 'admin')))->name('operations.catalogs.index');
Route::get('/reporting/executive', function (Request $request, ReportingConsoleController $controller) {
    if ($request->string('export')->isNotEmpty()) {
        return $controller($request);
    }

    return redirect(OperationsReporting::getUrl($request->query(), panel: 'admin'));
})->name('reporting.executive.index');
Route::get('/system/security', fn () => redirect(SecurityCenter::getUrl(request()->query(), panel: 'admin')))->name('system.security.index');
Route::get('/system/logs', fn () => redirect(SystemLogBoard::getUrl(request()->query(), panel: 'admin')))->name('system.logs.index');
Route::middleware('guest')->group(function (): void {
    Route::redirect('/login', '/admin/login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('/locale/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['es', 'en'], true), 404);
    $request->session()->put('locale', $locale);
    $user = $request->user();

    if ($user !== null) {
        $user->forceFill(['preferred_locale' => $locale])->save();
    }

    return back();
})->name('locale.switch');
Route::get('/payroll/acknowledgements/{token}', [PayrollAcknowledgementController::class, 'show'])->name('payroll.acknowledgements.show');
Route::post('/payroll/acknowledgements/{token}/sign', [PayrollAcknowledgementController::class, 'sign'])->name('payroll.acknowledgements.sign');
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/preferences/theme', function (Request $request) {
        $validated = $request->validate([
            'theme' => ['required', 'in:light,dark,system'],
        ]);

        $request->user()->forceFill([
            'preferred_theme' => $validated['theme'],
        ])->save();

        return response()->noContent();
    })->name('preferences.theme.store');
    Route::post('/operations/catalogs/fronts', [CatalogConsoleController::class, 'storeFront'])->name('operations.catalogs.fronts.store');
    Route::put('/operations/catalogs/fronts/{front:code}', [CatalogConsoleController::class, 'updateFront'])->name('operations.catalogs.fronts.update');
    Route::delete('/operations/catalogs/fronts/{front:code}', [CatalogConsoleController::class, 'destroyFront'])->name('operations.catalogs.fronts.destroy');
    Route::post('/operations/catalogs/crews', [CatalogConsoleController::class, 'storeCrew'])->name('operations.catalogs.crews.store');
    Route::put('/operations/catalogs/crews/{crew:code}', [CatalogConsoleController::class, 'updateCrew'])->name('operations.catalogs.crews.update');
    Route::delete('/operations/catalogs/crews/{crew:code}', [CatalogConsoleController::class, 'destroyCrew'])->name('operations.catalogs.crews.destroy');
    Route::post('/operations/catalogs/incident-categories', [CatalogConsoleController::class, 'storeIncidentCategory'])->name('operations.catalogs.incident-categories.store');
    Route::put('/operations/catalogs/incident-categories/{incidentCategory:code}', [CatalogConsoleController::class, 'updateIncidentCategory'])->name('operations.catalogs.incident-categories.update');
    Route::delete('/operations/catalogs/incident-categories/{incidentCategory:code}', [CatalogConsoleController::class, 'destroyIncidentCategory'])->name('operations.catalogs.incident-categories.destroy');
    Route::post('/operations/validation/{shift}', ValidationReviewController::class)->name('operations.validation.review');
    Route::post('/operations/shifts/{shift}/productions', [ShiftCaptureController::class, 'storeProduction'])->name('operations.shifts.production.store');
    Route::post('/operations/shifts/{shift}/incidents', [ShiftCaptureController::class, 'storeIncident'])->name('operations.shifts.incident.store');
    Route::post('/operations/shifts/{shift}/evidences', [ShiftCaptureController::class, 'storeEvidence'])->name('operations.shifts.evidence.store');
    Route::get('/operations/shifts/{shift}/evidences/{evidence}/download', [ShiftCaptureController::class, 'downloadEvidence'])->name('operations.shifts.evidence.download');
    Route::put('/operations/shifts/{shift}/evidences/{evidence}', [ShiftCaptureController::class, 'relinkEvidence'])->name('operations.shifts.evidence.update');
});
