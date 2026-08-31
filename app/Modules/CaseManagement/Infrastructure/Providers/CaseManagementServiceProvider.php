<?php

namespace App\Modules\CaseManagement\Infrastructure\Providers;

use App\Modules\CaseManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\CaseManagement\Infrastructure\Persistence\LaravelTransactionManager;
use App\Modules\CaseManagement\Infrastructure\Persistence\Repositories\EloquentCasoRepository;
use App\Modules\CaseManagement\Infrastructure\Persistence\Repositories\EloquentEtapaAlinhadoresParesRepository;
use Illuminate\Support\ServiceProvider;

class CaseManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CasoRepositoryInterface::class, EloquentCasoRepository::class);
        $this->app->bind(EtapaAlinhadoresParesRepositoryInterface::class, EloquentEtapaAlinhadoresParesRepository::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../Presentation/Http/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/../Persistence/Migrations');
    }
}
