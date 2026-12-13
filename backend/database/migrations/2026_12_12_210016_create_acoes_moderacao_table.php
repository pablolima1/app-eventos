<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acoes_moderacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moderador_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Usuário alvo');
            $table->foreignId('denuncia_id')->nullable()->constrained('denuncias')->nullOnDelete();
            $table->string('acao', 30)->comment('advertencia, suspensao, banimento, remocao_conteudo, reativacao');
            $table->text('motivo');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acoes_moderacao');
    }
};
