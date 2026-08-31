<?php

use App\Modules\AdminPanel\Presentation\Http\Middleware\CheckAdminPanelAccess;
use App\Modules\ProductionManagement\Presentation\Http\Controllers\EtapaProducaoController;
use App\Modules\ProductionManagement\Presentation\Http\Controllers\ProductionKanbanController;
use App\Modules\ProductionManagement\Presentation\Http\Controllers\ProductionLineController;
use App\Modules\ProductionManagement\Presentation\Http\Middleware\CheckProductionStagePermission;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', CheckAdminPanelAccess::class])
    ->prefix('admin/production')->name('admin.production.')
    ->group(function (): void {
        Route::get('line', [ProductionLineController::class, 'index'])
            ->middleware(CheckProductionStagePermission::class.':access_production_line')
            ->name('line');
        Route::get('kanban', [ProductionKanbanController::class, 'index'])
            ->middleware(CheckProductionStagePermission::class.':access_production_kanban')
            ->name('kanban');
        Route::get('stages', [EtapaProducaoController::class, 'index'])->middleware(CheckProductionStagePermission::class.':list_production_stages')->name('stages.index');
        Route::post('stages', [EtapaProducaoController::class, 'store'])->middleware(CheckProductionStagePermission::class.':create_production_stages')->name('stages.store');
        Route::put('stages/{id}', [EtapaProducaoController::class, 'update'])->whereUuid('id')->middleware(CheckProductionStagePermission::class.':edit_production_stages')->name('stages.update');
        Route::patch('stages/{id}/move', [EtapaProducaoController::class, 'move'])->whereUuid('id')->middleware(CheckProductionStagePermission::class.':reorder_production_stages')->name('stages.move');
        Route::patch('stages/{id}/deactivate', [EtapaProducaoController::class, 'deactivate'])->whereUuid('id')->middleware(CheckProductionStagePermission::class.':deactivate_production_stages')->name('stages.deactivate');
        Route::delete('stages/{id}', [EtapaProducaoController::class, 'destroy'])->whereUuid('id')->middleware(CheckProductionStagePermission::class.':delete_production_stages')->name('stages.destroy');
        Route::post('line/aligner-stages/{id}/start', [ProductionLineController::class, 'start'])
            ->whereUuid('id')
            ->middleware(CheckProductionStagePermission::class.':access_production_line')
            ->name('line.start');
        Route::post('line/aligner-stages/{id}/advance', [ProductionLineController::class, 'advance'])
            ->whereUuid('id')
            ->middleware(CheckProductionStagePermission::class.':access_production_line')
            ->name('line.advance');
        Route::post('line/aligner-stages/{id}/complete', [ProductionLineController::class, 'complete'])
            ->whereUuid('id')
            ->middleware(CheckProductionStagePermission::class.':access_production_line')
            ->name('line.complete');
    });
