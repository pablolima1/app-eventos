<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evento_atracao', function (Blueprint $table) {
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('atracao_id')->constrained('atracoes')->cascadeOnDelete();
            $table->dateTime('horario')->nullable();
            $table->unsignedSmallInteger('ordem')->default(0);

            $table->primary(['evento_id', 'atracao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_atracao');
    }
};
