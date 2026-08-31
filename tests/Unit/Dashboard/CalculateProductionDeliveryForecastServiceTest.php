<?php

namespace Tests\Unit\Dashboard;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use App\Modules\Dashboard\Application\DTOs\DashboardFiltersDTO;
use App\Modules\Dashboard\Application\Services\CalculateProductionDeliveryForecastService;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CalculateProductionDeliveryForecastServiceTest extends TestCase
{
    public function test_it_estimates_completion_using_historical_stage_duration(): void
    {
        $now = new DateTimeImmutable('2026-06-24 08:00:00');
        $stages = [
            (new EtapaProducao('Produção', 1))->setId('production'),
            (new EtapaProducao('Polimento', 2))->setId('polishing'),
        ];
        $historicalRecord = $this->record(
            'historical',
            new DateTimeImmutable('2026-06-20'),
            [
                new EtapaProducaoAlinhador(
                    'historical',
                    'production',
                    new DateTimeImmutable('2026-06-20 08:00:00'),
                    new DateTimeImmutable('2026-06-20 10:00:00'),
                ),
                new EtapaProducaoAlinhador(
                    'historical',
                    'polishing',
                    new DateTimeImmutable('2026-06-20 10:00:00'),
                    new DateTimeImmutable('2026-06-20 12:00:00'),
                ),
            ],
            completed: true,
        );
        $pendingRecord = $this->record(
            'pending',
            new DateTimeImmutable('2026-06-25'),
        );

        $result = (new CalculateProductionDeliveryForecastService)->execute(
            [$historicalRecord, $pendingRecord],
            $stages,
            $this->filters(),
            $now,
        );

        $this->assertSame(1, $result['today']);
        $this->assertSame(0, $result['atRisk']);
        $this->assertSame(2, $result['method']['historicalSamples']);
        $this->assertSame(
            '2026-06-24 12:00',
            (new DateTimeImmutable($result['items'][0]['estimatedAt']))
                ->format('Y-m-d H:i'),
        );
        $this->assertSame(-1, $result['items'][0]['differenceDays']);
    }

    /**
     * @param  array<int, EtapaProducaoAlinhador>  $history
     * @return array<string, mixed>
     */
    private function record(
        string $id,
        DateTimeImmutable $deadline,
        array $history = [],
        bool $completed = false,
    ): array {
        $case = (new Caso(
            dentistaId: 'dentist',
            tratamento: 'Alinhadores',
            pacienteId: 'patient',
            valor: '1000.00',
            formaPagamento: FormaPagamento::PIX,
            prazoEntrega: $deadline,
        ))->setId("case-{$id}");

        return [
            'stage' => (new EtapaAlinhadoresPares(
                etapa: 1,
                casoId: (string) $case->getId(),
                prazoSaida: $deadline,
            ))->setId($id),
            'case' => $case,
            'patient' => (new Paciente('Paciente'))->setId('patient'),
            'history' => $history,
            'current' => null,
            'completed' => $completed,
        ];
    }

    private function filters(): DashboardFiltersDTO
    {
        return new DashboardFiltersDTO(
            start: new DateTimeImmutable('2026-06-01'),
            end: new DateTimeImmutable('2026-06-30 23:59:59'),
            period: 'current_month',
        );
    }
}
