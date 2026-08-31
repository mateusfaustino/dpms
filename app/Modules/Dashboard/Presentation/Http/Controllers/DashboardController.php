<?php

namespace App\Modules\Dashboard\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Application\Services\GetProductionDashboardService;
use App\Modules\Dashboard\Presentation\Http\Requests\DashboardFiltersRequest;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private GetProductionDashboardService $dashboard,
    ) {}

    public function index(DashboardFiltersRequest $request): Response
    {
        return Inertia::render('dashboard', [
            'dashboard' => $this->dashboard->execute($request->toDTO()),
            'filters' => $request->validated(),
        ]);
    }
}
