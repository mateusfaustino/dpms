<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\PatientManagement\Infrastructure\Persistence\Seeders\PatientManagementSeeder;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Seeders\PermissionsManagementSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PermissionsManagementSeeder::class);
        $this->call(PatientManagementSeeder::class);

        // User::factory(10)->create();

        $adminRole = EloquentRoleModel::where('slug', 'ADMIN')->first();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role_id' => $adminRole?->id,
        ]);
    }
}
