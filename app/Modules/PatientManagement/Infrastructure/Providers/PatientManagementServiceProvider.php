<?php

namespace App\Modules\PatientManagement\Infrastructure\Providers;

use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Infrastructure\Persistence\Repositories\EloquentContatoRepository;
use App\Modules\PatientManagement\Infrastructure\Persistence\Repositories\EloquentPacienteRepository;
use Illuminate\Support\ServiceProvider;

class PatientManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PacienteRepositoryInterface::class,
            EloquentPacienteRepository::class
        );

        $this->app->bind(
            ContatoRepositoryInterface::class,
            EloquentContatoRepository::class
        );
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../Presentation/Http/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/../Persistence/Migrations');
    }
}
