<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapa_alinhadores_pares', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedInteger('etapa');
            $table->foreignUuid('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->date('prazo_saida');
            $table->date('data_saida')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->unique(['caso_id', 'etapa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapa_alinhadores_pares');
    }
};
