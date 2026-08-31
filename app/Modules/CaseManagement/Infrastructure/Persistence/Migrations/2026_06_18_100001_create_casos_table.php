<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dentista_id')->constrained('dentistas')->restrictOnDelete();
            $table->string('tratamento', 100);
            $table->foreignUuid('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->decimal('valor', 12, 2);
            $table->string('forma_de_pagamento', 32);
            $table->date('prazo_de_entrega');
            $table->string('nota_fiscal', 100)->nullable();
            $table->string('observacoes', 255)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casos');
    }
};
