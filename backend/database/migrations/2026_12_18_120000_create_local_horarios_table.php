<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locais')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana')->comment('0 = domingo ... 6 = sábado (dia em que abre)');
            $table->time('abre');
            $table->time('fecha')->comment('Menor ou igual a abre = fecha no dia seguinte');
            $table->timestamps();

            $table->index(['local_id', 'dia_semana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_horarios');
    }
};
