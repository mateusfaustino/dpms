<?php

namespace Tests\Feature\ProductionManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductionLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_view_production_line_board(): void
    {
        [, $alignerStageId] = $this->seedProductionScenario();

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.line'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/production/line')
                ->has('columns', 4)
                ->where('columns.0.title', 'Não iniciado')
                ->has('columns.0.items', 1)
                ->where('columns.0.items.0.stage.id', $alignerStageId)
                ->where('columns.0.items.0.patient_name', 'João Lima')
                ->where('columns.0.items.0.treatment', 'Alinhadores')
                ->where('columns.0.items.0.dentist_name', 'Dra. Ana')
                ->where('columns.0.items.0.clinic_name', null)
                ->where("productionLine.{$alignerStageId}.status", 'due_soon')
                ->where("productionLine.{$alignerStageId}.can_start", true)
                ->where('columns.1.stage.nome', 'Modelagem')
                ->has('columns.1.items', 0)
                ->where('columns.2.stage.nome', 'Impressão')
                ->has('columns.2.items', 0)
                ->where('columns.3.title', 'Concluído')
                ->has('columns.3.items', 0));
    }

    public function test_aligner_stage_with_exit_date_is_completed_even_without_production_history(): void
    {
        [, $alignerStageId] = $this->seedProductionScenario();
        $this->getConnection()
            ->table('etapa_alinhadores_pares')
            ->where('id', $alignerStageId)
            ->update(['data_saida' => '2026-06-24']);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.line'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('columns.0.items', 0)
                ->has('columns.3.items', 0)
                ->where("productionLine.{$alignerStageId}.status", 'completed')
                ->where("productionLine.{$alignerStageId}.completed_at", '2026-06-24T00:00:00-03:00')
                ->where("productionLine.{$alignerStageId}.current_stage", null)
                ->where("productionLine.{$alignerStageId}.next_stage", null)
                ->where("productionLine.{$alignerStageId}.can_start", false)
                ->where("productionLine.{$alignerStageId}.can_advance", false)
                ->where("productionLine.{$alignerStageId}.can_complete", false));
    }

    public function test_latest_open_movement_defines_current_production_stage(): void
    {
        [, $alignerStageId] = $this->seedProductionScenario();
        $this->getConnection()->table('etapa_producao_alinhadores')->insert([
            [
                'id' => (string) Str::uuid(),
                'id_etapa_alinhador' => $alignerStageId,
                'id_etapa_producao' => $this->productionStageId(1),
                'iniciado_em' => '2026-06-24 01:44:00',
                'concluido_em' => '2026-06-24 01:44:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'id_etapa_alinhador' => $alignerStageId,
                'id_etapa_producao' => $this->productionStageId(2),
                'iniciado_em' => '2026-06-27 01:44:00',
                'concluido_em' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.line'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('columns.1.items', 0)
                ->has('columns.2.items', 1)
                ->where('columns.2.items.0.stage.id', $alignerStageId)
                ->where(
                    "productionLine.{$alignerStageId}.current_stage.id",
                    $this->productionStageId(2),
                ));
    }

    public function test_completed_column_only_shows_items_completed_in_last_two_days(): void
    {
        [, $recentAlignerStageId] = $this->seedProductionScenario();
        $oldAlignerStageId = (string) Str::uuid();
        $originalStage = $this->getConnection()
            ->table('etapa_alinhadores_pares')
            ->where('id', $recentAlignerStageId)
            ->first();

        $this->getConnection()->table('etapa_alinhadores_pares')->insert([
            'id' => $oldAlignerStageId,
            'etapa' => 2,
            'caso_id' => $originalStage->caso_id,
            'prazo_saida' => now()->subDays(5)->format('Y-m-d'),
            'data_saida' => now()->subDays(3)->format('Y-m-d'),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getConnection()->table('etapa_producao_alinhadores')->insert([
            [
                'id' => (string) Str::uuid(),
                'id_etapa_alinhador' => $recentAlignerStageId,
                'id_etapa_producao' => $this->productionStageId(1),
                'iniciado_em' => now()->subHours(2),
                'concluido_em' => now()->subHour(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'id_etapa_alinhador' => $oldAlignerStageId,
                'id_etapa_producao' => $this->productionStageId(1),
                'iniciado_em' => now()->subDays(4),
                'concluido_em' => now()->subDays(3),
                'created_at' => now()->subDays(4),
                'updated_at' => now()->subDays(3),
            ],
        ]);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.production.line'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('columns.3.items', 1)
                ->where('columns.3.items.0.stage.id', $recentAlignerStageId)
                ->missing('columns.3.items.1'));
    }

    public function test_user_can_start_advance_and_complete_production_line(): void
    {
        [$caseId, $alignerStageId] = $this->seedProductionScenario();
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.production.line.start', $alignerStageId), [
                'iniciado_em' => '2026-06-24T09:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('etapa_producao_alinhadores', [
            'id_etapa_alinhador' => $alignerStageId,
            'id_etapa_producao' => $this->productionStageId(1),
            'concluido_em' => null,
        ]);

        $this->actingAs($user)
            ->post(route('admin.production.line.advance', $alignerStageId), [
                'concluido_em' => '2026-06-24T10:00',
                'proximo_iniciado_em' => '2026-06-24T10:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('etapa_producao_alinhadores', [
            'id_etapa_alinhador' => $alignerStageId,
            'id_etapa_producao' => $this->productionStageId(2),
            'concluido_em' => null,
        ]);

        $this->actingAs($user)
            ->post(route('admin.production.line.complete', $alignerStageId), [
                'concluido_em' => '2026-06-24T11:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('etapa_producao_alinhadores', [
            'id_etapa_alinhador' => $alignerStageId,
            'concluido_em' => null,
        ]);
        $this->assertDatabaseHas('etapa_alinhadores_pares', [
            'id' => $alignerStageId,
            'data_saida' => '2026-06-24',
        ]);

        $this->actingAs($user)
            ->get(route('admin.cases.show', $caseId))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where("productionLine.{$alignerStageId}.status", 'completed')
                ->where("productionLine.{$alignerStageId}.current_stage", null)
                ->has("productionLine.{$alignerStageId}.history", 2));

        $this->actingAs($user)
            ->get(route('admin.production.line'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('columns.0.items', 0)
                ->has('columns.1.items', 0)
                ->has('columns.2.items', 0)
                ->has('columns.3.items', 0)
                ->where("productionLine.{$alignerStageId}.status", 'completed'));
    }

    public function test_user_cannot_start_same_aligner_stage_twice(): void
    {
        [, $alignerStageId] = $this->seedProductionScenario();
        $user = $this->authorizedUser();
        $payload = ['iniciado_em' => '2026-06-24T09:00'];

        $this->actingAs($user)
            ->post(route('admin.production.line.start', $alignerStageId), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('admin.production.line.start', $alignerStageId), $payload)
            ->assertSessionHasErrors('iniciado_em');

        $this->assertDatabaseCount('etapa_producao_alinhadores', 1);
    }

    public function test_advance_rejects_next_start_before_current_completion(): void
    {
        [, $alignerStageId] = $this->seedProductionScenario();
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.production.line.start', $alignerStageId), [
                'iniciado_em' => '2026-06-24T09:00',
            ]);

        $this->actingAs($user)
            ->post(route('admin.production.line.advance', $alignerStageId), [
                'concluido_em' => '2026-06-24T10:00',
                'proximo_iniciado_em' => '2026-06-24T09:59',
            ])
            ->assertSessionHasErrors('proximo_iniciado_em');

        $this->assertDatabaseCount('etapa_producao_alinhadores', 1);
        $this->assertDatabaseHas('etapa_producao_alinhadores', [
            'id_etapa_alinhador' => $alignerStageId,
            'concluido_em' => null,
        ]);
    }

    public function test_editing_case_preserves_aligner_stage_and_production_history(): void
    {
        [$caseId, $alignerStageId] = $this->seedProductionScenario();
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.production.line.start', $alignerStageId), [
                'iniciado_em' => '2026-06-24T09:00',
            ]);

        $case = $this->getConnection()->table('casos')->where('id', $caseId)->first();

        $this->actingAs($user)
            ->put(route('admin.cases.update', $caseId), [
                'dentista_id' => $case->dentista_id,
                'tratamento' => 'Alinhadores atualizados',
                'paciente_id' => $case->paciente_id,
                'valor' => '2600.00',
                'forma_de_pagamento' => 'PIX',
                'prazo_de_entrega' => '2026-07-30',
                'nota_fiscal' => null,
                'observacoes' => null,
                'quantidade_etapas' => 1,
                'etapas' => [[
                    'etapa' => 1,
                    'prazo_saida' => '2026-07-02',
                    'data_saida' => null,
                ]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('etapa_alinhadores_pares', [
            'id' => $alignerStageId,
            'prazo_saida' => '2026-07-02 00:00:00',
        ]);
        $this->assertDatabaseHas('etapa_producao_alinhadores', [
            'id_etapa_alinhador' => $alignerStageId,
            'concluido_em' => null,
        ]);
    }

    private function seedProductionScenario(): array
    {
        $dentistId = (string) Str::uuid();
        $patientId = (string) Str::uuid();
        $caseId = (string) Str::uuid();
        $alignerStageId = (string) Str::uuid();

        $this->getConnection()->table('dentistas')->insert([
            'id' => $dentistId,
            'nome' => 'Dra. Ana',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getConnection()->table('pacientes')->insert([
            'id' => $patientId,
            'nome' => 'João Lima',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getConnection()->table('casos')->insert([
            'id' => $caseId,
            'dentista_id' => $dentistId,
            'tratamento' => 'Alinhadores',
            'paciente_id' => $patientId,
            'valor' => 2500,
            'forma_de_pagamento' => 'PIX',
            'prazo_de_entrega' => '2026-07-30',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getConnection()->table('etapa_alinhadores_pares')->insert([
            'id' => $alignerStageId,
            'etapa' => 1,
            'caso_id' => $caseId,
            'prazo_saida' => '2026-07-01',
            'data_saida' => null,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([1 => 'Modelagem', 2 => 'Impressão'] as $index => $name) {
            $this->getConnection()->table('etapa_producao')->insert([
                'id' => $this->productionStageId($index),
                'nome' => $name,
                'indice_etapa' => $index,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$caseId, $alignerStageId];
    }

    private function productionStageId(int $index): string
    {
        return match ($index) {
            1 => '10000000-0000-4000-8000-000000000001',
            2 => '10000000-0000-4000-8000-000000000002',
        };
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->create([
            'slug' => 'production-line-test',
            'name' => 'Production Line Test',
        ]);

        foreach ([
            'access_admin_panel',
            'access_production_line',
            'view_case',
            'edit_case',
        ] as $slug) {
            $permission = EloquentPermissionModel::query()->create([
                'slug' => $slug,
                'description' => $slug,
            ]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }
}
