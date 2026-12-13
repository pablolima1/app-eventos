<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eventos enviados pelo formulário "Divulgue seu evento" (sem login), esperando aprovação no painel.
     */
    public function up(): void
    {
        Schema::create('sugestoes_evento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cidade_id')->constrained('cidades')->restrictOnDelete();
            $table->string('local_nome', 150)->comment('Como a pessoa escreveu: o local pode ainda não existir no painel');
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->dateTime('inicia_em');
            $table->dateTime('termina_em')->nullable();
            $table->string('preco_tipo', 20)->default('nao_informado')->comment('gratuito, pago, nao_informado');
            $table->unsignedInteger('preco_min')->nullable()->comment('Centavos');
            $table->string('link')->nullable()->comment('Post do Instagram, página ou ingresso');
            $table->string('relacao', 20)->comment('local, produtor, publico');
            $table->string('contato_nome', 120);
            $table->string('contato_telefone', 20)->comment('Só dígitos');
            $table->foreignId('enviada_por')->nullable()->constrained('users')->nullOnDelete()->comment('Conta logada no app, se houver');
            $table->string('status', 20)->default('pendente')->index()->comment('pendente, aprovada, recusada');
            $table->foreignId('evento_id')->nullable()->constrained('eventos')->nullOnDelete();
            $table->text('motivo_recusa')->nullable();
            $table->foreignId('analisada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('analisada_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugestoes_evento');
    }
};
