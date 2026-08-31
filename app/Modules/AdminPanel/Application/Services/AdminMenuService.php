<?php

namespace App\Modules\AdminPanel\Application\Services;

use App\Modules\AdminPanel\Domain\Repositories\AdminMenuRepositoryInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

class AdminMenuService
{
    public function __construct(
        private readonly AdminMenuRepositoryInterface $adminMenuRepository,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function visibleFor(?Authenticatable $user): array
    {
        if ($user === null) {
            return [];
        }

        $visibleItems = [];

        foreach ($this->adminMenuRepository->all() as $key => $item) {
            $submenu = $this->visibleSubmenu($user, $item['submenu'] ?? []);
            $permissions = $this->stringList($item['permissions'] ?? []);

            if (! $this->canSee($user, $permissions) && $submenu === []) {
                continue;
            }

            $route = is_string($item['route'] ?? null) ? $item['route'] : '';

            $visibleItems[] = [
                'key' => (string) $key,
                'name' => (string) ($item['name'] ?? $key),
                'icon' => (string) ($item['icon'] ?? 'circle'),
                'route' => $route,
                'href' => $this->hrefForRoute($route),
                'submenu' => $submenu,
            ];
        }

        return $visibleItems;
    }

    /**
     * @return array<int, array{name: string, route: string, href: string}>
     */
    private function visibleSubmenu(Authenticatable $user, mixed $submenu): array
    {
        if (! is_array($submenu)) {
            return [];
        }

        $visibleItems = [];

        foreach ($submenu as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (! $this->canSee($user, $this->stringList($item['permissions'] ?? []))) {
                continue;
            }

            $route = is_string($item['route'] ?? null) ? $item['route'] : '';

            $visibleItems[] = [
                'name' => (string) ($item['name'] ?? $route),
                'route' => $route,
                'href' => $this->hrefForRoute($route),
            ];
        }

        return $visibleItems;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function canSee(Authenticatable $user, array $permissions): bool
    {
        if ($permissions === []) {
            return true;
        }

        if (! method_exists($user, 'hasPermission')) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (! $user->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    private function hrefForRoute(string $route): string
    {
        return $route !== '' && Route::has($route)
            ? route($route, absolute: false)
            : '#';
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $item): bool => is_string($item) && trim($item) !== '',
        ));
    }
}
