<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapa_producao', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nome', 50);
            $table->unsignedInteger('indice_etapa')->index();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapa_producao');
    }
};
