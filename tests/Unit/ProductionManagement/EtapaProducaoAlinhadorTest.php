<?php

namespace Tests\Unit\ProductionManagement;

use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

class EtapaProducaoAlinhadorTest extends TestCase
{
    public function test_it_can_be_completed_after_its_start(): void
    {
        $movement = new EtapaProducaoAlinhador(
            etapaAlinhadorId: 'aligner-stage',
            etapaProducaoId: 'production-stage',
            iniciadoEm: new DateTimeImmutable('2026-06-24 09:00:00'),
        );

        $movement->concluir(new DateTimeImmutable('2026-06-24 10:00:00'));

        $this->assertSame(
            '2026-06-24 10:00:00',
            $movement->getConcluidoEm()?->format('Y-m-d H:i:s'),
        );
    }

    public function test_it_rejects_completion_before_its_start(): void
    {
        $movement = new EtapaProducaoAlinhador(
            etapaAlinhadorId: 'aligner-stage',
            etapaProducaoId: 'production-stage',
            iniciadoEm: new DateTimeImmutable('2026-06-24 09:00:00'),
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('O término não pode ser anterior ao início da etapa.');

        $movement->concluir(new DateTimeImmutable('2026-06-24 08:59:00'));
    }
}
