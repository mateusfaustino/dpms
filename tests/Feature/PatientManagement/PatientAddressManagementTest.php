<?php

namespace Tests\Feature\PatientManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientAddressManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_patient_with_address(): void
    {
        $this->actingAs($this->authorizedUser())
            ->post(route('admin.patients.store'), [
                'nome' => 'Ana Souza',
                'numero_endereco' => '120A',
                'rua_endereco' => 'Rua das Flores',
                'bairro_endereco' => 'Centro',
                'cidade_endereco' => 'Fortaleza',
                'contatos' => [],
            ])
            ->assertRedirect(route('admin.patients.list'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pacientes', [
            'nome' => 'Ana Souza',
            'numero_endereco' => '120A',
            'rua_endereco' => 'Rua das Flores',
            'bairro_endereco' => 'Centro',
            'cidade_endereco' => 'Fortaleza',
        ]);
    }

    public function test_authorized_user_can_update_and_view_patient_address(): void
    {
        $patientId = $this->seedPatient();
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('admin.patients.update', $patientId), [
                'nome' => 'Bruno Lima',
                'numero_endereco' => '45',
                'rua_endereco' => 'Avenida Brasil',
                'bairro_endereco' => 'Aldeota',
                'cidade_endereco' => 'Fortaleza',
                'contatos' => [],
            ])
            ->assertRedirect(route('admin.patients.list'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pacientes', [
            'id' => $patientId,
            'numero_endereco' => '45',
            'rua_endereco' => 'Avenida Brasil',
            'bairro_endereco' => 'Aldeota',
            'cidade_endereco' => 'Fortaleza',
        ]);

        $this->actingAs($user)
            ->get(route('admin.patients.show', $patientId))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/show')
                ->where('paciente.numero_endereco', '45')
                ->where('paciente.rua_endereco', 'Avenida Brasil')
                ->where('paciente.bairro_endereco', 'Aldeota')
                ->where('paciente.cidade_endereco', 'Fortaleza'));
    }

    public function test_address_fields_respect_database_length_limits(): void
    {
        $this->actingAs($this->authorizedUser())
            ->from(route('admin.patients.create'))
            ->post(route('admin.patients.store'), [
                'nome' => 'Carla Mendes',
                'numero_endereco' => str_repeat('1', 11),
                'rua_endereco' => str_repeat('R', 51),
                'bairro_endereco' => str_repeat('B', 51),
                'cidade_endereco' => str_repeat('C', 51),
                'contatos' => [],
            ])
            ->assertRedirect(route('admin.patients.create'))
            ->assertSessionHasErrors([
                'numero_endereco',
                'rua_endereco',
                'bairro_endereco',
                'cidade_endereco',
            ]);
    }

    public function test_patient_list_includes_summary_and_full_address(): void
    {
        $patientId = $this->seedPatient([
            'numero_endereco' => '120A',
            'rua_endereco' => 'Rua das Flores',
            'bairro_endereco' => 'Centro',
            'cidade_endereco' => 'Fortaleza',
        ]);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.list'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('pacientes.data.0.id', $patientId)
                ->where('pacientes.data.0.endereco_resumo', 'Centro • Fortaleza')
                ->where('pacientes.data.0.endereco_completo', 'Rua das Flores, 120A - Centro - Fortaleza'));
    }

    public function test_patient_list_searches_by_main_term(): void
    {
        $patientId = $this->seedPatient([
            'nome' => 'Ana Souza',
            'cpf' => '12345678901',
            'email' => 'ana@example.com',
            'rua_endereco' => 'Rua das Flores',
            'bairro_endereco' => 'Centro',
            'cidade_endereco' => 'Fortaleza',
        ]);
        $this->seedPatient([
            'nome' => 'Bruno Lima',
            'cpf' => '98765432100',
            'email' => 'bruno@example.com',
            'bairro_endereco' => 'Aldeota',
            'cidade_endereco' => 'Sobral',
        ]);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.list', ['search' => 'Fortaleza']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('filters.search', 'Fortaleza')
                ->where('pacientes.data.0.id', $patientId)
                ->has('pacientes.data', 1));

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.list', ['search' => '123.456']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('filters.search', '123.456')
                ->where('pacientes.data.0.id', $patientId)
                ->has('pacientes.data', 1));
    }

    public function test_patient_list_includes_quick_summary_indicators(): void
    {
        $patientWithCase = $this->seedPatient([
            'nome' => 'Ana Souza',
            'numero_endereco' => '120A',
            'rua_endereco' => 'Rua das Flores',
            'bairro_endereco' => 'Centro',
            'cidade_endereco' => 'Fortaleza',
        ]);
        $this->seedPatient([
            'nome' => 'Bruno Lima',
            'active' => false,
        ]);
        $this->seedClinicalCase($patientWithCase);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.list'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('summary.total', 2)
                ->where('summary.active', 1)
                ->where('summary.with_clinical_cases', 1)
                ->where('summary.missing_complete_address', 1));
    }

    public function test_patient_list_accepts_allowed_per_page_values(): void
    {
        foreach (range(1, 20) as $index) {
            $this->seedPatient(['nome' => 'Paciente '.$index]);
        }
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('admin.patients.list', ['per_page' => 10]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('pacientes.per_page', 10)
                ->has('pacientes.data', 10));

        $this->actingAs($user)
            ->get(route('admin.patients.list', ['per_page' => 12]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_patient_list_can_be_sorted_by_allowed_columns(): void
    {
        $oldestPatient = $this->seedPatient([
            'nome' => 'Ana Souza',
            'data_nascimento' => '1980-01-01',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(1),
        ]);
        $youngestPatient = $this->seedPatient([
            'nome' => 'Bruno Lima',
            'data_nascimento' => '2000-01-01',
            'created_at' => now()->subDay(),
            'updated_at' => now(),
        ]);
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('admin.patients.list', [
                'sort' => 'birth_date',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('filters.sort', 'birth_date')
                ->where('filters.direction', 'desc')
                ->where('pacientes.data.0.id', $youngestPatient)
                ->where('pacientes.data.1.id', $oldestPatient));

        $this->actingAs($user)
            ->get(route('admin.patients.list', ['sort' => 'email']))
            ->assertSessionHasErrors('sort');
    }

    public function test_patient_list_filters_by_incomplete_address(): void
    {
        $incompletePatient = $this->seedPatient([
            'nome' => 'Ana Souza',
            'cidade_endereco' => 'Fortaleza',
        ]);
        $this->seedPatient([
            'nome' => 'Bruno Lima',
            'numero_endereco' => '120',
            'rua_endereco' => 'Rua das Flores',
            'bairro_endereco' => 'Centro',
            'cidade_endereco' => 'Fortaleza',
        ]);

        $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.list', [
                'address_completeness' => 'incomplete',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/patients/list')
                ->where('filters.address_completeness', 'incomplete')
                ->where('pacientes.data.0.id', $incompletePatient)
                ->has('pacientes.data', 1));
    }

    public function test_patient_export_respects_filters_and_sanitizes_csv_values(): void
    {
        $exportedId = $this->seedPatient([
            'nome' => '=Ana Souza',
            'email' => 'ana@example.com',
            'cpf' => '00000000062',
            'cidade_endereco' => 'Fortaleza',
        ]);
        $this->seedPatient([
            'nome' => 'Bruno Lima',
            'email' => 'bruno@example.com',
            'cidade_endereco' => 'Sobral',
        ]);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.export', [
                'format' => 'csv',
                'search' => 'Fortaleza',
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('pacientes-filtrados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee("'=Ana Souza", false);
        $response->assertSee('000.000.000-62', false);
        $response->assertDontSee('Bruno Lima', false);

        $this->assertDatabaseHas('pacientes', ['id' => $exportedId]);
    }

    public function test_patient_export_can_limit_to_selected_ids(): void
    {
        $selectedId = $this->seedPatient(['nome' => 'Ana Souza']);
        $this->seedPatient(['nome' => 'Bruno Lima']);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.patients.export', [
                'format' => 'csv',
                'ids' => [$selectedId],
            ]));

        $response->assertOk();
        $response->assertDownload('pacientes-selecionados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee('Ana Souza', false);
        $response->assertDontSee('Bruno Lima', false);
    }

    public function test_authorized_user_can_activate_and_deactivate_patients_in_bulk(): void
    {
        $activeId = $this->seedPatient(['active' => true]);
        $inactiveId = $this->seedPatient(['active' => false]);
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.patients.bulk-status'), [
                'action' => 'deactivate',
                'ids' => [$activeId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pacientes', [
            'id' => $activeId,
            'active' => false,
        ]);

        $this->actingAs($user)
            ->post(route('admin.patients.bulk-status'), [
                'action' => 'activate',
                'ids' => [$inactiveId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pacientes', [
            'id' => $inactiveId,
            'active' => true,
        ]);
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->firstOrCreate([
            'slug' => 'patient-test-admin',
        ], [
            'name' => 'Patient Test Admin',
        ]);
        $permission = EloquentPermissionModel::query()->firstOrCreate([
            'slug' => 'access_admin_panel',
        ], [
            'description' => 'Access admin panel',
        ]);
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function seedPatient(array $overrides = []): string
    {
        $patientId = (string) Str::uuid();

        $this->getConnection()->table('pacientes')->insert(array_merge([
            'id' => $patientId,
            'nome' => 'Bruno Lima',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        return $patientId;
    }

    private function seedClinicalCase(string $patientId): void
    {
        $dentistId = (string) Str::uuid();

        $this->getConnection()->table('dentistas')->insert([
            'id' => $dentistId,
            'nome' => 'Dra. Ana',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getConnection()->table('casos')->insert([
            'id' => (string) Str::uuid(),
            'dentista_id' => $dentistId,
            'tratamento' => 'Alinhadores',
            'paciente_id' => $patientId,
            'valor' => 2500,
            'forma_de_pagamento' => 'PIX',
            'prazo_de_entrega' => now()->addDays(30)->toDateString(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
