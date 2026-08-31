<?php

use App\Modules\AdminPanel\Presentation\Http\Middleware\CheckAdminPanelAccess;
use App\Modules\DentistManagement\Presentation\Http\Controllers\DentistaController;
use App\Modules\DentistManagement\Presentation\Http\Middleware\CheckDentistPermission;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', CheckAdminPanelAccess::class])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('dentists', [DentistaController::class, 'index'])->middleware(CheckDentistPermission::class.':list_dentists')->name('dentists.list');
    Route::get('dentists/export', [DentistaController::class, 'export'])->middleware(CheckDentistPermission::class.':list_dentists')->name('dentists.export');
    Route::post('dentists/bulk-status', [DentistaController::class, 'bulkStatus'])->middleware(CheckDentistPermission::class.':deactivate_dentist')->name('dentists.bulk-status');
    Route::get('dentists/create', [DentistaController::class, 'create'])->middleware(CheckDentistPermission::class.':create_dentists')->name('dentists.create');
    Route::post('dentists', [DentistaController::class, 'store'])->middleware(CheckDentistPermission::class.':create_dentists')->name('dentists.store');
    Route::get('dentists/{id}', [DentistaController::class, 'show'])->middleware(CheckDentistPermission::class.':list_dentists')->whereUuid('id')->name('dentists.show');
    Route::get('dentists/{id}/edit', [DentistaController::class, 'edit'])->middleware(CheckDentistPermission::class.':edit_dentist')->whereUuid('id')->name('dentists.edit');
    Route::put('dentists/{id}', [DentistaController::class, 'update'])->middleware(CheckDentistPermission::class.':edit_dentist')->whereUuid('id')->name('dentists.update');
    Route::post('dentists/{id}/deactivate', [DentistaController::class, 'deactivate'])->middleware(CheckDentistPermission::class.':deactivate_dentist')->whereUuid('id')->name('dentists.deactivate');
});
