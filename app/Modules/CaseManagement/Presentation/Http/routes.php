<?php

use App\Modules\AdminPanel\Presentation\Http\Middleware\CheckAdminPanelAccess;
use App\Modules\CaseManagement\Presentation\Http\Controllers\CasoController;
use App\Modules\CaseManagement\Presentation\Http\Middleware\CheckCasePermission;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', CheckAdminPanelAccess::class])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('cases', [CasoController::class, 'index'])->middleware(CheckCasePermission::class.':list_cases')->name('cases.list');
    Route::get('cases/export', [CasoController::class, 'export'])->middleware(CheckCasePermission::class.':list_cases')->name('cases.export');
    Route::post('cases/bulk-status', [CasoController::class, 'bulkStatus'])->middleware(CheckCasePermission::class.':deactivate_case')->name('cases.bulk-status');
    Route::get('cases/create', [CasoController::class, 'create'])->middleware(CheckCasePermission::class.':create_cases')->name('cases.create');
    Route::post('cases', [CasoController::class, 'store'])->middleware(CheckCasePermission::class.':create_cases')->name('cases.store');
    Route::get('cases/{id}', [CasoController::class, 'show'])->whereUuid('id')->middleware(CheckCasePermission::class.':view_case')->name('cases.show');
    Route::get('cases/{id}/edit', [CasoController::class, 'edit'])->whereUuid('id')->middleware(CheckCasePermission::class.':edit_case')->name('cases.edit');
    Route::put('cases/{id}', [CasoController::class, 'update'])->whereUuid('id')->middleware(CheckCasePermission::class.':edit_case')->name('cases.update');
    Route::post('cases/{id}/deactivate', [CasoController::class, 'deactivate'])->whereUuid('id')->middleware(CheckCasePermission::class.':deactivate_case')->name('cases.deactivate');
});
