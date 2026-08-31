<?php

use App\Modules\AdminPanel\Presentation\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    Route::get('admin/unauthorized', [AdminController::class, 'unauthorized'])
        ->name('admin.unauthorized');

});
