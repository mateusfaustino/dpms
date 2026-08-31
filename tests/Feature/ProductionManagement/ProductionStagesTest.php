<?php

namespace Tests\Feature\ProductionManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionStagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_manage_and_reorder_production_stages(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)->post(route('admin.production.stages.store'), ['nome' => 'Modelagem'])->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('admin.production.stages.store'), ['nome' => 'Acabamento'])->assertSessionHasNoErrors();

        $modelagem = $this->getConnection()->table('etapa_producao')->where('nome', 'Modelagem')->first();
        $acabamento = $this->getConnection()->table('etapa_producao')->where('nome', 'Acabamento')->first();

        $this->actingAs($user)
            ->patch(route('admin.production.stages.move', $acabamento->id), ['direction' => 'up'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('etapa_producao', ['id' => $acabamento->id, 'indice_etapa' => 1]);
        $this->assertDatabaseHas('etapa_producao', ['id' => $modelagem->id, 'indice_etapa' => 2]);

        $this->actingAs($user)->patch(route('admin.production.stages.deactivate', $acabamento->id))->assertSessionHasNoErrors();
        $this->actingAs($user)->delete(route('admin.production.stages.destroy', $acabamento->id))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('etapa_producao', ['id' => $acabamento->id]);
    }

    public function test_active_stage_cannot_be_deleted(): void
    {
        $id = (string) Str::uuid();
        $this->getConnection()->table('etapa_producao')->insert([
            'id' => $id, 'nome' => 'Impressão', 'indice_etapa' => 1, 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->authorizedUser())
            ->delete(route('admin.production.stages.destroy', $id))
            ->assertSessionHasErrors('id');

        $this->assertDatabaseHas('etapa_producao', ['id' => $id]);
    }

    public function test_user_without_module_permission_receives_forbidden_response(): void
    {
        $role = EloquentRoleModel::query()->create(['slug' => 'limited', 'name' => 'Limited']);
        $permission = EloquentPermissionModel::query()->create(['slug' => 'access_admin_panel', 'description' => 'Access']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get(route('admin.production.stages.index'))->assertForbidden();
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->create(['slug' => 'production-test', 'name' => 'Production Test']);
        foreach ([
            'access_admin_panel', 'list_production_stages', 'create_production_stages',
            'edit_production_stages', 'reorder_production_stages',
            'deactivate_production_stages', 'delete_production_stages',
        ] as $slug) {
            $permission = EloquentPermissionModel::query()->create(['slug' => $slug, 'description' => $slug]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }
}
