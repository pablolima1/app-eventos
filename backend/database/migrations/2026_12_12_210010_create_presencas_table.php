<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->comment('vou, talvez');
            $table->string('visibilidade', 20)->default('anonima')->comment('anonima, todos, quem_sigo, mutuos');
            $table->string('genero', 20)->comment('Cópia do perfil na confirmação');
            $table->unsignedTinyInteger('idade')->comment('Idade na confirmação. Uso interno: a API só devolve faixas');
            $table->timestamps();

            $table->unique(['evento_id', 'user_id']);
            $table->index(['evento_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencas');
    }
};
