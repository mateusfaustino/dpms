<?php

namespace App\Modules\AdminPanel\Infrastructure\Providers;

use App\Modules\AdminPanel\Domain\Repositories\AdminMenuRepositoryInterface;
use App\Modules\AdminPanel\Infrastructure\Persistence\Repositories\ConfigAdminMenuRepository;
use Illuminate\Support\ServiceProvider;

class AdminPanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdminMenuRepositoryInterface::class, ConfigAdminMenuRepository::class);

        $this->mergeConfigFrom(
            __DIR__.'/../../Presentation/Http/Infrastructure/Config/Menu.php',
            'admin-panel'
        );
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
