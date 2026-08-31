<?php

namespace App\Modules\AdminPanel\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function dashboard(): Response
    {
        return Inertia::render('dashboard');
    }

    public function unauthorized(): Response
    {
        return Inertia::render('admin/unauthorized');
    }
}
