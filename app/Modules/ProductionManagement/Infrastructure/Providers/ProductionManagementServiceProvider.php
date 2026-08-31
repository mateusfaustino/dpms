<?php

namespace App\Modules\ProductionManagement\Infrastructure\Providers;

use App\Modules\ProductionManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoAlinhadorRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use App\Modules\ProductionManagement\Infrastructure\Persistence\LaravelTransactionManager;
use App\Modules\ProductionManagement\Infrastructure\Persistence\Repositories\EloquentEtapaProducaoAlinhadorRepository;
use App\Modules\ProductionManagement\Infrastructure\Persistence\Repositories\EloquentEtapaProducaoRepository;
use Illuminate\Support\ServiceProvider;

class ProductionManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EtapaProducaoRepositoryInterface::class, EloquentEtapaProducaoRepository::class);
        $this->app->bind(
            EtapaProducaoAlinhadorRepositoryInterface::class,
            EloquentEtapaProducaoAlinhadorRepository::class,
        );
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../Presentation/Http/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/../Persistence/Migrations');
    }
}
