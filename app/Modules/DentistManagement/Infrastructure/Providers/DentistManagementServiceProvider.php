<?php

namespace App\Modules\DentistManagement\Infrastructure\Providers;

use App\Modules\DentistManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\DentistManagement\Infrastructure\Persistence\LaravelTransactionManager;
use App\Modules\DentistManagement\Infrastructure\Persistence\Repositories\EloquentClinicaRepository;
use App\Modules\DentistManagement\Infrastructure\Persistence\Repositories\EloquentContatoDentistaRepository;
use App\Modules\DentistManagement\Infrastructure\Persistence\Repositories\EloquentDentistaRepository;
use Illuminate\Support\ServiceProvider;

class DentistManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DentistaRepositoryInterface::class, EloquentDentistaRepository::class);
        $this->app->bind(ClinicaRepositoryInterface::class, EloquentClinicaRepository::class);
        $this->app->bind(ContatoDentistaRepositoryInterface::class, EloquentContatoDentistaRepository::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../Presentation/Http/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/../Persistence/Migrations');
    }
}
