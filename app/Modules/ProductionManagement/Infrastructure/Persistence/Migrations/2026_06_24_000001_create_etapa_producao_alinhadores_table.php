<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapa_producao_alinhadores', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('id_etapa_alinhador')
                ->constrained('etapa_alinhadores_pares')
                ->restrictOnDelete();
            $table->foreignUuid('id_etapa_producao')
                ->constrained('etapa_producao')
                ->restrictOnDelete();
            $table->timestamp('iniciado_em');
            $table->timestamp('concluido_em')->nullable();
            $table->timestamps();

            $table->unique(
                ['id_etapa_alinhador', 'id_etapa_producao'],
                'etapa_prod_alinhador_etapa_unique',
            );
            $table->index(
                ['id_etapa_alinhador', 'concluido_em'],
                'etapa_prod_alinhador_atual_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapa_producao_alinhadores');
    }
};
