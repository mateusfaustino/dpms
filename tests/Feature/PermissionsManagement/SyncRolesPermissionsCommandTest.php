<?php

namespace Tests\Feature\PermissionsManagement;

use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncRolesPermissionsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_alias_creates_missing_permissions_and_synchronizes_role_links(): void
    {
        EloquentPermissionModel::query()->create([
            'slug' => 'existing_permission',
            'description' => 'existing_permission',
        ]);

        config()->set('permissions-management.roles', [
            'TEST_ROLE' => [
                'name' => 'Test role',
                'permissions' => [
                    'existing_permission',
                    'new_permission',
                ],
            ],
        ]);

        $this->artisan('auth:sync')
            ->expectsOutput('Created permission: new_permission')
            ->expectsOutput('Synchronized permissions for role: TEST_ROLE')
            ->expectsOutput('Roles and permissions synchronized successfully.')
            ->assertSuccessful();

        $this->assertDatabaseHas('permissions', [
            'slug' => 'new_permission',
        ]);
        $this->assertDatabaseCount('role_permissions', 2);
    }

    public function test_command_reports_when_nothing_changed(): void
    {
        config()->set('permissions-management.roles', [
            'TEST_ROLE' => [
                'name' => 'Test role',
                'permissions' => ['new_permission'],
            ],
        ]);

        $this->artisan('auth:sync')->assertSuccessful();

        $this->artisan('auth:sync')
            ->expectsOutput('Roles and permissions are already synchronized.')
            ->assertSuccessful();
    }
}
