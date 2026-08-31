<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->string('numero_endereco', 10)->nullable()->after('data_nascimento');
            $table->string('rua_endereco', 50)->nullable()->after('numero_endereco');
            $table->string('bairro_endereco', 50)->nullable()->after('rua_endereco');
            $table->string('cidade_endereco', 50)->nullable()->after('bairro_endereco');
        });
    }

    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropColumn([
                'numero_endereco',
                'rua_endereco',
                'bairro_endereco',
                'cidade_endereco',
            ]);
        });
    }
};
