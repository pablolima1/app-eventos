<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denuncias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('denunciante_id')->nullable()->constrained('users')->nullOnDelete();
            $table->morphs('denunciavel');
            $table->string('motivo', 30)->comment('assedio, perfil_falso, menor_de_idade, conteudo_improprio, spam, outro');
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('aberta')->index()->comment('aberta, em_analise, resolvida, descartada');
            $table->foreignId('resolvida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolvida_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denuncias');
    }
};
