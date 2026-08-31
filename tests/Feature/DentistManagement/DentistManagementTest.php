<?php

namespace Tests\Feature\DentistManagement;

use App\Models\User;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DentistManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_dentist_with_new_clinic_and_contact(): void
    {
        $this->actingAs($this->authorizedUser())
            ->post(route('admin.dentists.store'), [
                'nome' => 'Dra. Marina Alves',
                'cro' => 'CE-12345',
                'email' => 'marina@example.com',
                'nova_clinica' => [
                    'nome' => 'Clínica Sorriso',
                    'numero_endereco' => '120',
                    'rua_endereco' => 'Rua Silva Jatahy',
                    'bairro_endereco' => 'Aldeota',
                    'cidade_endereco' => 'Fortaleza',
                ],
                'contatos' => [['numero' => '(85) 99999-1234', 'whatsapp' => true]],
            ])
            ->assertRedirect(route('admin.dentists.list'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clinicas', [
            'nome' => 'Clínica Sorriso',
            'rua_endereco' => 'Rua Silva Jatahy',
            'cidade_endereco' => 'Fortaleza',
        ]);
        $this->assertDatabaseHas('dentistas', ['nome' => 'Dra. Marina Alves', 'cro' => 'CE-12345', 'active' => true]);
        $this->assertDatabaseHas('contatos_dentista', ['numero' => '85999991234', 'whatsapp' => true, 'active' => true]);
    }

    public function test_deactivating_dentist_also_deactivates_contacts(): void
    {
        $dentistaId = (string) Str::uuid();
        $contatoId = (string) Str::uuid();
        $this->seedDentista($dentistaId, $contatoId);

        $this->actingAs($this->authorizedUser())
            ->post(route('admin.dentists.deactivate', $dentistaId))
            ->assertRedirect(route('admin.dentists.list'));

        $this->assertDatabaseHas('dentistas', ['id' => $dentistaId, 'active' => false]);
        $this->assertDatabaseHas('contatos_dentista', ['id' => $contatoId, 'active' => false]);
    }

    public function test_duplicate_cro_is_rejected(): void
    {
        $dentistaId = (string) Str::uuid();
        $this->seedDentista($dentistaId, (string) Str::uuid());

        $this->actingAs($this->authorizedUser())
            ->from(route('admin.dentists.create'))
            ->post(route('admin.dentists.store'), ['nome' => 'Outro Dentista', 'cro' => 'CE-12345', 'contatos' => []])
            ->assertRedirect(route('admin.dentists.create'))
            ->assertSessionHasErrors('cro');
    }

    public function test_dentist_list_accepts_filters_and_per_page(): void
    {
        $this->withoutVite();
        $clinicId = (string) Str::uuid();
        $this->seedClinica($clinicId, 'Clinica Sorriso');

        foreach (range(1, 12) as $index) {
            $this->seedDentista((string) Str::uuid(), (string) Str::uuid(), [
                'nome' => 'Dentista '.$index,
                'cro' => 'CE-10'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'email' => 'dentista'.$index.'@example.com',
                'clinica_id' => $clinicId,
            ]);
        }

        $this->seedDentista((string) Str::uuid(), (string) Str::uuid(), [
            'nome' => 'Dentista sem clinica',
            'cro' => 'CE-20000',
            'email' => 'semclinica@example.com',
            'clinica_id' => null,
        ]);

        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('admin.dentists.list', [
                'per_page' => 10,
                'has_clinic' => 'yes',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dentists/list')
                ->where('dentistas.per_page', 10)
                ->where('filters.has_clinic', 'yes')
                ->has('dentistas.data', 10));

        $this->actingAs($user)
            ->get(route('admin.dentists.list', ['per_page' => 12]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_dentist_export_respects_filters_and_sanitizes_csv_values(): void
    {
        $clinicId = (string) Str::uuid();
        $this->seedClinica($clinicId, 'Clinica Sorriso');
        $exportedId = (string) Str::uuid();

        $this->seedDentista($exportedId, (string) Str::uuid(), [
            'nome' => '=Dra. Ana',
            'cro' => 'CE-00001',
            'email' => 'ana@example.com',
            'clinica_id' => $clinicId,
        ]);
        $this->seedDentista((string) Str::uuid(), (string) Str::uuid(), [
            'nome' => 'Dr. Bruno',
            'cro' => 'CE-99999',
            'email' => 'bruno@example.com',
        ]);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.dentists.export', [
                'format' => 'csv',
                'search' => 'Sorriso',
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('dentistas-filtrados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee("'=Dra. Ana", false);
        $response->assertSee('CE-00001', false);
        $response->assertDontSee('Dr. Bruno', false);

        $this->assertDatabaseHas('dentistas', ['id' => $exportedId]);
    }

    public function test_dentist_export_can_limit_to_selected_ids(): void
    {
        $selectedId = (string) Str::uuid();
        $this->seedDentista($selectedId, (string) Str::uuid(), ['nome' => 'Dra. Ana']);
        $this->seedDentista((string) Str::uuid(), (string) Str::uuid(), [
            'nome' => 'Dr. Bruno',
            'cro' => 'CE-99998',
            'email' => 'bruno-selected@example.com',
        ]);

        $response = $this->actingAs($this->authorizedUser())
            ->get(route('admin.dentists.export', [
                'format' => 'csv',
                'ids' => [$selectedId],
            ]));

        $response->assertOk();
        $response->assertDownload('dentistas-selecionados-'.now()->format('Y-m-d').'.csv');
        $response->assertSee('Dra. Ana', false);
        $response->assertDontSee('Dr. Bruno', false);
    }

    public function test_authorized_user_can_activate_and_deactivate_dentists_in_bulk(): void
    {
        $activeId = (string) Str::uuid();
        $inactiveId = (string) Str::uuid();
        $this->seedDentista($activeId, (string) Str::uuid(), ['active' => true]);
        $this->seedDentista($inactiveId, (string) Str::uuid(), [
            'active' => false,
            'cro' => 'CE-54321',
            'email' => 'inactive@example.com',
        ]);
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('admin.dentists.bulk-status'), [
                'action' => 'deactivate',
                'ids' => [$activeId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dentistas', [
            'id' => $activeId,
            'active' => false,
        ]);

        $this->actingAs($user)
            ->post(route('admin.dentists.bulk-status'), [
                'action' => 'activate',
                'ids' => [$inactiveId],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dentistas', [
            'id' => $inactiveId,
            'active' => true,
        ]);
    }

    private function authorizedUser(): User
    {
        $role = EloquentRoleModel::query()->create(['slug' => 'test-admin', 'name' => 'Test Admin']);
        foreach (['access_admin_panel', 'list_dentists', 'create_dentists', 'edit_dentist', 'deactivate_dentist'] as $slug) {
            $permission = EloquentPermissionModel::query()->create([
                'slug' => $slug,
                'description' => $slug,
            ]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function seedDentista(string $dentistaId, string $contatoId, array $overrides = []): void
    {
        $this->getConnection()->table('dentistas')->insert(array_merge([
            'id' => $dentistaId, 'nome' => 'Dr. Paulo Lima', 'cro' => 'CE-12345',
            'email' => 'paulo@example.com', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
        $this->getConnection()->table('contatos_dentista')->insert([
            'id' => $contatoId, 'dentista_id' => $dentistaId, 'numero' => '85999990000',
            'whatsapp' => true, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function seedClinica(string $clinicId, string $name): void
    {
        $this->getConnection()->table('clinicas')->insert([
            'id' => $clinicId,
            'nome' => $name,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
