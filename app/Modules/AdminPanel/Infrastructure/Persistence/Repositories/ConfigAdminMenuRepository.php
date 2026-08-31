<?php

namespace App\Modules\AdminPanel\Infrastructure\Persistence\Repositories;

use App\Modules\AdminPanel\Domain\Repositories\AdminMenuRepositoryInterface;

class ConfigAdminMenuRepository implements AdminMenuRepositoryInterface
{
    public function all(): array
    {
        $menu = config('admin-panel.menu', []);

        return is_array($menu) ? $menu : [];
    }
}
