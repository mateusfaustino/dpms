<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return redirect('/admin');
    }

    return Inertia::render('welcome');
})->name('home');

Route::redirect('dashboard', '/admin')->name('dashboard');

require __DIR__.'/settings.php';
