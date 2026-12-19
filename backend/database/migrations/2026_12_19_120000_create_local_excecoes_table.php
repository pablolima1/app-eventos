<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_excecoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locais')->cascadeOnDelete();
            $table->date('data')->comment('Dia em que vale, no lugar do horário da semana');
            $table->time('abre')->nullable()->comment('Null = fechado no dia');
            $table->time('fecha')->nullable()->comment('Menor ou igual a abre = fecha no dia seguinte');
            $table->string('motivo', 80)->nullable()->comment('Ex.: feriado, evento fechado, reforma');
            $table->timestamps();

            $table->unique(['local_id', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_excecoes');
    }
};
