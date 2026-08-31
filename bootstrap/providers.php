<?php

use App\Modules\AdminPanel\Infrastructure\Providers\AdminPanelServiceProvider;
use App\Modules\CaseManagement\Infrastructure\Providers\CaseManagementServiceProvider;
use App\Modules\Dashboard\Infrastructure\Providers\DashboardServiceProvider;
use App\Modules\DentistManagement\Infrastructure\Providers\DentistManagementServiceProvider;
use App\Modules\PatientManagement\Infrastructure\Providers\PatientManagementServiceProvider;
use App\Modules\PermissionsManagement\Infrastructure\Providers\PermissionsManagementServiceProvider;
use App\Modules\ProductionManagement\Infrastructure\Providers\ProductionManagementServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    PermissionsManagementServiceProvider::class,
    AdminPanelServiceProvider::class,
    CaseManagementServiceProvider::class,
    PatientManagementServiceProvider::class,
    DentistManagementServiceProvider::class,
    ProductionManagementServiceProvider::class,
    DashboardServiceProvider::class,
];
