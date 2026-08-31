<?php

namespace Tests\Unit\ProductionManagement;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\ProductionManagement\Application\Services\GetDeadlineKanbanService;
use App\Modules\ProductionManagement\Application\Services\GetProductionLineStatusService;
use DateTimeImmutable;
use DateTimeZone;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

class GetDeadlineKanbanServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_period_view_groups_overdue_and_today_without_duplication(): void
    {
        $timezone = new DateTimeZone('America/Sao_Paulo');
        $today = new DateTimeImmutable('today', $timezone);
        $overdue = $this->alignerStage('stage-overdue', $today->modify('-1 day'));
        $dueToday = $this->alignerStage('stage-today', $today);
        $case = $this->clinicalCase();
        $patient = (new Paciente('João'))->setId('patient-id');

        $stages = Mockery::mock(EtapaAlinhadoresParesRepositoryInterface::class);
        $stages->shouldReceive('findAllActivePending')->once()->andReturn([$overdue, $dueToday]);

        $cases = Mockery::mock(CasoRepositoryInterface::class);
        $cases->shouldReceive('findByIds')->once()->andReturn(['case-id' => $case]);

        $patients = Mockery::mock(PacienteRepositoryInterface::class);
        $patients->shouldReceive('findByIds')->once()->andReturn(['patient-id' => $patient]);

        $status = Mockery::mock(GetProductionLineStatusService::class);
        $status->shouldReceive('execute')->once()->andReturn([]);

        $result = (new GetDeadlineKanbanService(
            $stages,
            $cases,
            $patients,
            $status,
        ))->execute('period', 0);

        $columns = [];
        foreach ($result['columns'] as $column) {
            $columns[$column['key']] = $column;
        }

        $this->assertCount(1, $columns['overdue']['items']);
        $this->assertCount(1, $columns['today']['items']);
        $this->assertSame('João', $columns['today']['items'][0]['patient_name']);
    }

    public function test_week_and_month_views_have_overdue_plus_five_periods(): void
    {
        $stages = Mockery::mock(EtapaAlinhadoresParesRepositoryInterface::class);
        $stages->shouldReceive('findAllActivePending')->twice()->andReturn([]);

        $cases = Mockery::mock(CasoRepositoryInterface::class);
        $cases->shouldReceive('findByIds')->twice()->andReturn([]);

        $patients = Mockery::mock(PacienteRepositoryInterface::class);
        $patients->shouldReceive('findByIds')->twice()->andReturn([]);

        $status = Mockery::mock(GetProductionLineStatusService::class);
        $status->shouldReceive('execute')->twice()->andReturn([]);

        $service = new GetDeadlineKanbanService($stages, $cases, $patients, $status);

        $this->assertCount(6, $service->execute('week', 0)['columns']);
        $this->assertCount(6, $service->execute('month', 1)['columns']);
    }

    private function alignerStage(string $id, DateTimeImmutable $deadline): EtapaAlinhadoresPares
    {
        return (new EtapaAlinhadoresPares(
            etapa: 1,
            casoId: 'case-id',
            prazoSaida: $deadline,
        ))->setId($id);
    }

    private function clinicalCase(): Caso
    {
        return (new Caso(
            dentistaId: 'dentist-id',
            tratamento: 'Alinhadores',
            pacienteId: 'patient-id',
            valor: '1000.00',
            formaPagamento: FormaPagamento::PIX,
            prazoEntrega: new DateTimeImmutable('+1 month'),
        ))->setId('case-id');
    }
}
