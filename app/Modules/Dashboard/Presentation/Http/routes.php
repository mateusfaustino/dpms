<?php

use App\Modules\AdminPanel\Presentation\Http\Middleware\CheckAdminPanelAccess;
use App\Modules\Dashboard\Presentation\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', CheckAdminPanelAccess::class])
    ->get('admin', [DashboardController::class, 'index'])
    ->name('admin.dashboard');
