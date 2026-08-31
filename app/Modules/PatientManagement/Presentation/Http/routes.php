<?php

use App\Modules\AdminPanel\Presentation\Http\Middleware\CheckAdminPanelAccess;
use App\Modules\PatientManagement\Presentation\Http\Controllers\PacienteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    Route::middleware(['auth', CheckAdminPanelAccess::class])
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('patients', [PacienteController::class, 'index'])
                ->name('patients.list');

            Route::get('patients/export', [PacienteController::class, 'export'])
                ->name('patients.export');

            Route::post('patients/bulk-status', [PacienteController::class, 'bulkStatus'])
                ->name('patients.bulk-status');

            Route::get('patients/create', [PacienteController::class, 'create'])
                ->name('patients.create');

            Route::post('patients', [PacienteController::class, 'store'])
                ->name('patients.store');

            Route::get('patients/{id}', [PacienteController::class, 'show'])
                ->name('patients.show');

            Route::get('patients/{id}/edit', [PacienteController::class, 'edit'])
                ->name('patients.edit');

            Route::put('patients/{id}', [PacienteController::class, 'update'])
                ->name('patients.update');

            Route::post('patients/{id}/deactivate', [PacienteController::class, 'deactivate'])
                ->name('patients.deactivate');
        });
});
