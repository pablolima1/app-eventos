<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uma linha por pessoa, por evento, por dia. O hash identifica o usuário ou o dispositivo, sem guardar IP.
     */
    public function up(): void
    {
        Schema::create('visualizacoes_evento', function (Blueprint $table) {
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->char('visitante_hash', 64);
            $table->date('dia');

            $table->primary(['evento_id', 'visitante_hash', 'dia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visualizacoes_evento');
    }
};
