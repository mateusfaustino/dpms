<?php

namespace Tests\Feature\CaseManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CaseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_case_with_aligner_stages(): void
    {
        [$dentistaId, $pacienteId] = $this->references();

        $this->actingAs($this->authorizedUser())
            ->post(route('admin.cases.store'), $this->payload($dentistaId, $pacienteId))
            ->assertSessionHasNoErrors();

        $caso = $this->getConnection()->table('casos')->where('tratamento', 'Alinhadores superiores')->first();
        $this->assertNotNull($caso);
        $this->assertDatabaseHas('casos', [
            'id' => $caso->id, 'forma_de_pagamento' => 'PIX', 'active' => true,
        ]);
        $this->assertDatabaseCount('etapa_alinhadores_pares', 2);
        $this->assertDatabaseHas('etapa_alinhadores_pares', ['caso_id' => $caso->id, 'etapa' => 2]);
    }

    public function test_updating_case_replaces_its_stages_atomically(): void
    {
        [$dentistaId, $pacienteId] = $this->references();
        $user = $this->authorizedUser();
        $this->actingAs($user)->post(route('admin.cases.store'), $this->payload($dentistaId, $pacienteId));
        $caso = $this->getConnection()->table('casos')->first();
        $payload = $this->payload($dentistaId, $pacienteId);
        $payload['tratamento'] = 'Refinamento';
        $payload['quantidade_etapas'] = 1;
        $payload['etapas'] = [['etapa' => 1, 'prazo_saida' => '2026-07-15', 'data_saida' => null]];

        $this->actingAs($user)->put(route('admin.cases.update', $caso->id), $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('casos', ['id' => $caso->id, 'tratamento' => 'Refinamento']);
        $this->assertDatabaseCount('etapa_alinhadores_pares', 1);
    }

    public function test_deactivating_case_also_deactivates_stages(): void
    {
        [$dentistaId, $pacienteId] = $this->references();
        $user = $this->authorizedUser();
        $this->actingAs($user)->post(route('admin.cases.store'), $this->payload($dentistaId, $pacienteId));
        $caso = $this->getConnection()->table('casos')->first();

        $this->actingAs($user)->post(route('admin.cases.deactivate', $caso->id))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('casos', ['id' => $caso->id, 'active' => false]);
        $this->assertDatabaseMissing('etapa_alinhadores_pares', ['caso_id' => $caso->id, 'active' => true]);
    }

    public function test_invalid_payment_method_and_mismatched_stage_count_are_rejected(): void
    {
        [$dentistaId, $pacienteId] = $this->references();
        $payload = $this->payload($dentistaId, $pacienteId);
        $payload['forma_de_pagamento'] = 'CRIPTOMOEDA';
        $payload['quantidade_etapas'] = 3;

        $this->actingAs($this->authorizedUser())
            ->post(route('admin.cases.store'), $payload)
            ->assertSessionHasErrors(['forma_de_pagamento', 'etapas']);
    }

    public function test_case_list_accepts_filters_and_per_page(): void
    {
        $this->withoutVite();
        [$dentistaId, $pacienteId] = $this->references();

        foreach (range(1, 12) as $index) {
            $this->seedCase((string) Str::uuid(), $dentistaId, $pacienteId, [
                'tratamento' => 'Caso '.$index,
                'prazo_de_entrega' => '2026-07-01',
            ]);
        }

        $this->seedCase((string) Str::uuid(), $dentistaId, $pacienteId, [
            'tratamento' => 'Caso inativo',
            'active' => false,
            'prazo_de_entrega' => '2026-07-01',
        ]);

        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('admin.cases.list', [
                'per_page' => 10,
                'due' => 'upcoming',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/cases/list')
                ->where('casos.per_page', 10)
                ->where('filters.due', 'upcoming')
                ->has('casos.data', 10));

        $this->actingAs($user)
            ->get(route('admin.cases.list', ['per_page' => 12]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_case_export_respects_filters_and_sanitizes_csv_values(): void
    {
        [$dentistaId, $pacienteId] = $this->references();

        $this->seedCase((string) Str::uuid(), $dentistaId, $pacienteId, [
            'tratamento' => '=Alinhador',
            'nota_fiscal' => 'NF-001',
        ]);
        $this->seedCase((string) Str::uuid(), $dentistaId, $pacienteId, [
            'tratamento' => 'Outro caso',
            'nota_fiscal' => 'NF-999',
        ]);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.cases.export', [
                'format' => 'csv',
                'search' => 'Alinhador',
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('casos-filtrados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee("'=Alinhador", false);
        $response->assertSee('NF-001', false);
        $response->assertDontSee('Outro caso', false);
    }

    public function test_case_export_can_limit_to_selected_ids(): void
    {
        [$dentistaId, $pacienteId] = $this->references();
        $selectedId = (string) Str::uuid();

        $this->seedCase($selectedId, $dentistaId, $pacienteId, [
            'tratamento' => 'Selecionado',
        ]);
        $this->seedCase((string) Str::uuid(), $dentistaId, $pacienteId, [
            'tratamento' => 'Nao selecionado',
        ]);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.cases.export', [
                'format' => 'csv',
                'ids' => [$selectedId],
            ]));

        $response->assertOk();
        $response->assertDownload('casos-selecionados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee('Selecionado', false);
        $response->assertDontSee('Nao selecionado', false);
    }

    public function test_authorized_user_can_activate_and_deactivate_cases_in_bulk(): void
    {
        [$dentistaId, $pacienteId] = $this->references();
        $activeId = (string) Str::uuid();
        $inactiveId = (string) Str::uuid();
        $stageId = (string) Str::uuid();
        $this->seedCase($activeId, $dentistaId, $pacienteId, ['active' => true]);
        $this->seedCase($inactiveId, $dentistaId, $pacienteId, ['active' => false]);
        $this->getConnection()->table('etapa_alinhadores_pares')->insert([
            'id' => $stageId,
            'caso_id' => $activeId,
            'etapa' => 1,
            'prazo_saida' => '2026-07-01',
            'data_saida' => null,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.cases.bulk-status'), [
                'action' => 'deactivate',
                'ids' => [$activeId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('casos', [
            'id' => $activeId,
            'active' => false,
        ]);
        $this->assertDatabaseHas('etapa_alinhadores_pares', [
            'id' => $stageId,
            'active' => false,
        ]);

        $this->actingAs($user)
            ->post(route('admin.cases.bulk-status'), [
                'action' => 'activate',
                'ids' => [$inactiveId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('casos', [
            'id' => $inactiveId,
            'active' => true,
        ]);
    }

    private function references(): array
    {
        $dentistaId = (string) Str::uuid();
        $pacienteId = (string) Str::uuid();
        $this->getConnection()->table('dentistas')->insert([
            'id' => $dentistaId, 'nome' => 'Dra. Ana', 'cro' => 'CE-9988', 'email' => null,
            'clinica_id' => null, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getConnection()->table('pacientes')->insert([
            'id' => $pacienteId, 'nome' => 'João Lima', 'primeiro_caso' => null, 'cpf' => null,
            'email' => null, 'data_nascimento' => null, 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$dentistaId, $pacienteId];
    }

    private function payload(string $dentistaId, string $pacienteId): array
    {
        return [
            'dentista_id' => $dentistaId, 'tratamento' => 'Alinhadores superiores',
            'paciente_id' => $pacienteId, 'valor' => '2500.00', 'forma_de_pagamento' => 'PIX',
            'prazo_de_entrega' => '2026-08-01', 'nota_fiscal' => 'NF-2026-10',
            'observacoes' => 'Prioridade normal.', 'quantidade_etapas' => 2,
            'etapas' => [
                ['etapa' => 1, 'prazo_saida' => '2026-07-01', 'data_saida' => null],
                ['etapa' => 2, 'prazo_saida' => '2026-07-15', 'data_saida' => null],
            ],
        ];
    }

    private function seedCase(string $caseId, string $dentistaId, string $pacienteId, array $overrides = []): void
    {
        $this->getConnection()->table('casos')->insert(array_merge([
            'id' => $caseId,
            'dentista_id' => $dentistaId,
            'tratamento' => 'Alinhadores superiores',
            'paciente_id' => $pacienteId,
            'valor' => '2500.00',
            'forma_de_pagamento' => 'PIX',
            'prazo_de_entrega' => '2026-08-01',
            'nota_fiscal' => 'NF-2026-10',
            'observacoes' => 'Prioridade normal.',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->create(['slug' => 'case-test', 'name' => 'Case Test']);
        foreach (['access_admin_panel', 'list_cases', 'create_cases', 'view_case', 'edit_case', 'deactivate_case'] as $slug) {
            $permission = EloquentPermissionModel::query()->create(['slug' => $slug, 'description' => $slug]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }
}
