<?php

namespace Database\Seeders;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GeneralDemoSeeder extends Seeder
{
    private const TOTAL = 1000;

    /** @var array<int, array{nome: string, indice_etapa: int}> */
    private array $productionStages = [
        ['nome' => 'Producao', 'indice_etapa' => 1],
        ['nome' => 'Polimento', 'indice_etapa' => 2],
        ['nome' => 'Embalagem', 'indice_etapa' => 3],
        ['nome' => 'Entrega', 'indice_etapa' => 4],
    ];

    /** @var array<int, array{cidade: string, bairros: array<int, string>, ruas: array<int, string>}> */
    private array $locations = [
        [
            'cidade' => 'Fortaleza',
            'bairros' => ['Aldeota', 'Meireles', 'Coco', 'Papicu', 'Messejana', 'Benfica', 'Fatima', 'Parquelandia'],
            'ruas' => ['Rua Ana Bilhar', 'Avenida Santos Dumont', 'Rua Tiburcio Cavalcante', 'Rua Osvaldo Cruz', 'Avenida Dom Luis'],
        ],
        [
            'cidade' => 'Caucaia',
            'bairros' => ['Centro', 'Jurema', 'Tabapua', 'Icarai', 'Cumbuco'],
            'ruas' => ['Rua Juaci Sampaio Pontes', 'Avenida Dom Almeida Lustosa', 'Rua Tobias Correia', 'Avenida Central'],
        ],
        [
            'cidade' => 'Maracanau',
            'bairros' => ['Centro', 'Pajucara', 'Jereissati I', 'Industrial', 'Acaracuzinho'],
            'ruas' => ['Avenida Padre Jose Holanda do Vale', 'Rua Manoel Pereira', 'Avenida Contorno Sul', 'Rua Sao Jose'],
        ],
        [
            'cidade' => 'Eusebio',
            'bairros' => ['Centro', 'Coacu', 'Tamatanduba', 'Guaribas'],
            'ruas' => ['Avenida Eusebio de Queiroz', 'Rua Santa Cecilia', 'Rua Irma Ambrosina', 'Avenida Cicero Sa'],
        ],
        [
            'cidade' => 'Aquiraz',
            'bairros' => ['Centro', 'Porto das Dunas', 'Prainha', 'Iguape'],
            'ruas' => ['Rua Virgilio Coelho', 'Avenida Litoranea', 'Rua da Prainha', 'Avenida Caminho do Sol'],
        ],
        [
            'cidade' => 'Pacatuba',
            'bairros' => ['Centro', 'Jereissati', 'Pavuna', 'Monguba'],
            'ruas' => ['Rua Coronel Joao Carlos', 'Avenida XV de Novembro', 'Rua Padre Pedro de Alencar', 'Rua Santo Antonio'],
        ],
    ];

    /** @var array<int, string> */
    private array $firstNames = [
        'Ana', 'Bruno', 'Camila', 'Daniel', 'Eduarda', 'Felipe', 'Gabriela', 'Henrique', 'Isabela', 'Joao',
        'Karina', 'Lucas', 'Mariana', 'Nicolas', 'Olivia', 'Paulo', 'Renata', 'Sergio', 'Tatiana', 'Vinicius',
    ];

    /** @var array<int, string> */
    private array $lastNames = [
        'Silva', 'Santos', 'Oliveira', 'Souza', 'Rodrigues', 'Ferreira', 'Alves', 'Pereira', 'Lima', 'Gomes',
        'Costa', 'Ribeiro', 'Martins', 'Carvalho', 'Melo', 'Barbosa', 'Castro', 'Nunes', 'Rocha', 'Correia',
    ];

    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('etapa_producao_alinhadores')->truncate();
        DB::table('etapa_alinhadores_pares')->truncate();
        DB::table('casos')->truncate();
        DB::table('contatos_dentista')->truncate();
        DB::table('dentistas')->truncate();
        DB::table('clinicas')->truncate();
        DB::table('contatos')->truncate();
        DB::table('pacientes')->truncate();

        Schema::enableForeignKeyConstraints();

        $now = now();
        $today = CarbonImmutable::today();
        $pacienteIds = [];
        $dentistaIds = [];

        $pacientes = [];
        $contatos = [];
        $clinicas = [];
        $dentistas = [];
        $contatosDentista = [];
        $productionStageIds = $this->ensureProductionStages($now);

        for ($i = 1; $i <= self::TOTAL; $i++) {
            $pacienteId = (string) Str::uuid();
            $dentistaId = (string) Str::uuid();
            $clinicaId = (string) Str::uuid();
            $pacienteIds[] = $pacienteId;
            $dentistaIds[] = $dentistaId;

            $patientAddress = $this->address($i);
            $clinicAddress = $this->address($i + 317);

            $pacientes[] = [
                'id' => $pacienteId,
                'nome' => $this->personName($i),
                'primeiro_caso' => $this->caseTitle($i),
                'cpf' => str_pad((string) $i, 11, '0', STR_PAD_LEFT),
                'email' => sprintf('paciente%04d@exemplo.test', $i),
                'data_nascimento' => $today->subYears(18 + ($i % 63))->subDays($i % 365)->format('Y-m-d'),
                'numero_endereco' => $patientAddress['numero'],
                'rua_endereco' => $patientAddress['rua'],
                'bairro_endereco' => $patientAddress['bairro'],
                'cidade_endereco' => $patientAddress['cidade'],
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $contatos[] = [
                'id' => (string) Str::uuid(),
                'paciente_id' => $pacienteId,
                'numero' => $this->phone($i),
                'whatsapp' => true,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $clinicas[] = [
                'id' => $clinicaId,
                'nome' => sprintf('Clinica Sorriso %04d', $i),
                'numero_endereco' => $clinicAddress['numero'],
                'rua_endereco' => $clinicAddress['rua'],
                'bairro_endereco' => $clinicAddress['bairro'],
                'cidade_endereco' => $clinicAddress['cidade'],
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $dentistas[] = [
                'id' => $dentistaId,
                'nome' => 'Dr(a). '.$this->personName($i + 1000),
                'cro' => sprintf('CE-%05d', $i),
                'email' => sprintf('dentista%04d@exemplo.test', $i),
                'clinica_id' => $clinicaId,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $contatosDentista[] = [
                'id' => (string) Str::uuid(),
                'dentista_id' => $dentistaId,
                'numero' => $this->phone($i + 1000),
                'whatsapp' => true,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->insertChunks('pacientes', $pacientes);
        $this->insertChunks('contatos', $contatos);
        $this->insertChunks('clinicas', $clinicas);
        $this->insertChunks('dentistas', $dentistas);
        $this->insertChunks('contatos_dentista', $contatosDentista);

        $this->seedCases($pacienteIds, $dentistaIds, $productionStageIds, $today, $now);
    }

    /** @return array<int, string> */
    private function ensureProductionStages(DateTimeInterface $now): array
    {
        $ids = [];

        foreach ($this->productionStages as $stage) {
            $existing = DB::table('etapa_producao')
                ->where('indice_etapa', $stage['indice_etapa'])
                ->first();

            if ($existing !== null) {
                DB::table('etapa_producao')
                    ->where('id', $existing->id)
                    ->update([
                        'nome' => $stage['nome'],
                        'active' => true,
                        'updated_at' => $now,
                    ]);

                $ids[$stage['indice_etapa']] = $existing->id;

                continue;
            }

            $id = (string) Str::uuid();

            DB::table('etapa_producao')->insert([
                'id' => $id,
                'nome' => $stage['nome'],
                'indice_etapa' => $stage['indice_etapa'],
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $ids[$stage['indice_etapa']] = $id;
        }

        ksort($ids);

        return $ids;
    }

    /**
     * @param  array<int, string>  $pacienteIds
     * @param  array<int, string>  $dentistaIds
     * @param  array<int, string>  $productionStageIds
     */
    private function seedCases(
        array $pacienteIds,
        array $dentistaIds,
        array $productionStageIds,
        CarbonImmutable $today,
        DateTimeInterface $now,
    ): void {
        $casos = [];
        $etapas = [];
        $productionHistory = [];
        $paymentMethods = array_map(
            static fn (FormaPagamento $formaPagamento): string => $formaPagamento->value,
            FormaPagamento::cases(),
        );

        for ($i = 1; $i <= self::TOTAL; $i++) {
            $caseId = (string) Str::uuid();
            $state = $this->caseState($i);
            $dueDate = match ($state) {
                'finished' => $today->subDays(35 + ($i % 120)),
                'overdue' => $today->subDays(1 + ($i % 45)),
                'due_soon' => $today->addDays(1 + ($i % 7)),
                default => $today->addDays(14 + ($i % 120)),
            };

            $casos[] = [
                'id' => $caseId,
                'dentista_id' => $dentistaIds[$i - 1],
                'tratamento' => $this->caseTitle($i),
                'paciente_id' => $pacienteIds[$i - 1],
                'valor' => number_format(1200 + (($i % 85) * 73.5), 2, '.', ''),
                'forma_de_pagamento' => $paymentMethods[$i % count($paymentMethods)],
                'prazo_de_entrega' => $dueDate->format('Y-m-d'),
                'nota_fiscal' => $state === 'finished' || $i % 3 !== 0 ? sprintf('NF-%06d', $i) : null,
                'observacoes' => $this->caseObservation($state, $i),
                'active' => $state !== 'finished',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $stageCount = 3 + ($i % 10);
            $startDate = $dueDate->subDays($stageCount * 5);

            for ($stage = 1; $stage <= $stageCount; $stage++) {
                $alignerStageId = (string) Str::uuid();
                $stageDueDate = $startDate->addDays($stage * 5);
                $isCompletedStage = $state === 'finished'
                    || ($state === 'active' && $stage < $stageCount - 1)
                    || ($state === 'due_soon' && $stage <= max(1, $stageCount - 2))
                    || ($state === 'overdue' && $stage <= intdiv($stageCount, 2));
                $dataSaida = $isCompletedStage ? $stageDueDate->subDays($i % 3) : null;

                $etapas[] = [
                    'id' => $alignerStageId,
                    'etapa' => $stage,
                    'caso_id' => $caseId,
                    'prazo_saida' => $stageDueDate->format('Y-m-d'),
                    'data_saida' => $dataSaida?->format('Y-m-d'),
                    'active' => $state !== 'finished',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                array_push(
                    $productionHistory,
                    ...$this->productionHistoryForStage(
                        $alignerStageId,
                        $productionStageIds,
                        $stageDueDate,
                        $state,
                        $isCompletedStage,
                        $dataSaida,
                        $i,
                        $now,
                    ),
                );
            }
        }

        $this->insertChunks('casos', $casos);
        $this->insertChunks('etapa_alinhadores_pares', $etapas);
        $this->insertChunks('etapa_producao_alinhadores', $productionHistory);
    }

    /**
     * @param  array<int, string>  $productionStageIds
     * @return array<int, array<string, mixed>>
     */
    private function productionHistoryForStage(
        string $alignerStageId,
        array $productionStageIds,
        CarbonImmutable $stageDueDate,
        string $state,
        bool $isCompletedStage,
        ?CarbonImmutable $dataSaida,
        int $index,
        DateTimeInterface $now,
    ): array {
        if ($state === 'finished' || $isCompletedStage) {
            $completedAt = $dataSaida?->setTime(16, 0) ?? $stageDueDate->setTime(16, 0);

            return $this->completedProductionHistory(
                $alignerStageId,
                $productionStageIds,
                $completedAt,
                $index,
                $now,
            );
        }

        $currentStageIndex = match ($state) {
            'overdue' => 3 + ($index % 2),
            'due_soon' => 2 + ($index % 2),
            default => 1 + ($index % 4),
        };

        return $this->openProductionHistory(
            $alignerStageId,
            $productionStageIds,
            $stageDueDate,
            $currentStageIndex,
            $index,
            $now,
        );
    }

    /**
     * @param  array<int, string>  $productionStageIds
     * @return array<int, array<string, mixed>>
     */
    private function completedProductionHistory(
        string $alignerStageId,
        array $productionStageIds,
        CarbonImmutable $completedAt,
        int $index,
        DateTimeInterface $now,
    ): array {
        $history = [];
        $start = $completedAt->subDays(4)->setTime(8 + ($index % 2), 0);

        foreach ($productionStageIds as $stageIndex => $productionStageId) {
            $startedAt = $start->addDays($stageIndex - 1);
            $finishedAt = $stageIndex === count($productionStageIds)
                ? $completedAt
                : $startedAt->addHours(6 + ($index % 3));

            $history[] = $this->productionHistoryRow(
                $alignerStageId,
                $productionStageId,
                $startedAt,
                $finishedAt,
                $now,
            );
        }

        return $history;
    }

    /**
     * @param  array<int, string>  $productionStageIds
     * @return array<int, array<string, mixed>>
     */
    private function openProductionHistory(
        string $alignerStageId,
        array $productionStageIds,
        CarbonImmutable $stageDueDate,
        int $currentStageIndex,
        int $index,
        DateTimeInterface $now,
    ): array {
        $history = [];
        $start = $stageDueDate->subDays(6 + ($index % 5))->setTime(8 + ($index % 3), 0);

        foreach ($productionStageIds as $stageIndex => $productionStageId) {
            if ($stageIndex > $currentStageIndex) {
                break;
            }

            $startedAt = $start->addDays($stageIndex - 1);
            $finishedAt = $stageIndex === $currentStageIndex
                ? null
                : $startedAt->addHours(5 + ($index % 4));

            $history[] = $this->productionHistoryRow(
                $alignerStageId,
                $productionStageId,
                $startedAt,
                $finishedAt,
                $now,
            );
        }

        return $history;
    }

    private function productionHistoryRow(
        string $alignerStageId,
        string $productionStageId,
        CarbonImmutable $startedAt,
        ?CarbonImmutable $finishedAt,
        DateTimeInterface $now,
    ): array {
        return [
            'id' => (string) Str::uuid(),
            'id_etapa_alinhador' => $alignerStageId,
            'id_etapa_producao' => $productionStageId,
            'iniciado_em' => $startedAt->format('Y-m-d H:i:s'),
            'concluido_em' => $finishedAt?->format('Y-m-d H:i:s'),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function caseState(int $index): string
    {
        return match (true) {
            $index <= 220 => 'finished',
            $index <= 420 => 'overdue',
            $index <= 650 => 'due_soon',
            default => 'active',
        };
    }

    private function personName(int $index): string
    {
        $first = $this->firstNames[$index % count($this->firstNames)];
        $last = $this->lastNames[intdiv($index, count($this->firstNames)) % count($this->lastNames)];
        $secondLast = $this->lastNames[($index * 7) % count($this->lastNames)];

        return "{$first} {$last} {$secondLast}";
    }

    private function caseTitle(int $index): string
    {
        $types = [
            'Alinhadores transparentes',
            'Ortodontico digital',
            'Refinamento estetico',
            'Contencao pos-tratamento',
            'Planejamento de alinhadores',
        ];

        return sprintf('%s #%04d', $types[$index % count($types)], $index);
    }

    private function caseObservation(string $state, int $index): string
    {
        return match ($state) {
            'finished' => 'Caso finalizado com todas as etapas de alinhadores concluidas.',
            'overdue' => 'Caso ativo com prazo vencido e etapas pendentes.',
            'due_soon' => 'Caso ativo proximo ao prazo de entrega.',
            default => 'Caso ativo em acompanhamento regular.',
        };
    }

    /** @return array{numero: string, rua: string, bairro: string, cidade: string} */
    private function address(int $index): array
    {
        $location = $this->locations[$index % count($this->locations)];

        return [
            'numero' => (string) (100 + ($index % 8900)),
            'rua' => $location['ruas'][$index % count($location['ruas'])],
            'bairro' => $location['bairros'][$index % count($location['bairros'])],
            'cidade' => $location['cidade'],
        ];
    }

    private function phone(int $index): string
    {
        return sprintf('(85) 9%04d-%04d', 1000 + ($index % 9000), ($index * 37) % 10000);
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function insertChunks(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
