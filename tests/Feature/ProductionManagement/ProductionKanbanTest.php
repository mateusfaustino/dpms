<?php

namespace Tests\Feature\ProductionManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductionKanbanTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_view_weekly_deadline_kanban(): void
    {
        $this->seedScenario();

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.kanban', ['view' => 'week', 'page' => 0]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/production/kanban')
                ->where('filters.view', 'week')
                ->where('filters.page', 0)
                ->has('columns', 6)
                ->has('productionLine'));
    }

    public function test_invalid_view_is_rejected(): void
    {
        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.kanban', ['view' => 'invalid']))
            ->assertSessionHasErrors('view');
    }

    private function seedScenario(): void
    {
        $dentistId = (string) Str::uuid();
        $patientId = (string) Str::uuid();
        $caseId = (string) Str::uuid();

        $this->getConnection()->table('dentistas')->insert([
            'id' => $dentistId, 'nome' => 'Dra. Ana', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getConnection()->table('pacientes')->insert([
            'id' => $patientId, 'nome' => 'João Lima', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getConnection()->table('casos')->insert([
            'id' => $caseId, 'dentista_id' => $dentistId, 'tratamento' => 'Alinhadores',
            'paciente_id' => $patientId, 'valor' => 2500, 'forma_de_pagamento' => 'PIX',
            'prazo_de_entrega' => now()->addMonth()->format('Y-m-d'), 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getConnection()->table('etapa_alinhadores_pares')->insert([
            'id' => (string) Str::uuid(), 'etapa' => 1, 'caso_id' => $caseId,
            'prazo_saida' => now()->addDays(2)->format('Y-m-d'), 'data_saida' => null,
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getConnection()->table('etapa_producao')->insert([
            'id' => (string) Str::uuid(), 'nome' => 'Modelagem', 'indice_etapa' => 1,
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->create([
            'slug' => 'kanban-test',
            'name' => 'Kanban Test',
        ]);

        foreach (['access_admin_panel', 'access_production_kanban', 'access_production_line'] as $slug) {
            $permission = EloquentPermissionModel::query()->create([
                'slug' => $slug,
                'description' => $slug,
            ]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }
}
