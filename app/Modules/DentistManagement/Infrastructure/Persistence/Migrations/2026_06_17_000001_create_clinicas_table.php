<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinicas', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nome', 100);
            $table->string('numero_endereco', 10)->nullable();
            $table->string('bairro_endereco', 50)->nullable();
            $table->string('cidade_endereco', 50)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinicas');
    }
};
