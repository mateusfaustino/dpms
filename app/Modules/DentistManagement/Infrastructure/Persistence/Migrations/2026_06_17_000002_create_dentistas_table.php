<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dentistas', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nome', 100);
            $table->string('cro', 15)->nullable()->unique();
            $table->string('email', 50)->nullable()->unique();
            $table->foreignUuid('clinica_id')->nullable()->constrained('clinicas')->nullOnDelete();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dentistas');
    }
};
