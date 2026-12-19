<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cidade_id')->constrained('cidades')->restrictOnDelete()->comment('Cópia da cidade do local');
            $table->foreignId('local_id')->constrained('locais')->restrictOnDelete();
            $table->string('tipo', 20)->default('especial')->comment('especial (cadastrado) ou funcionamento (gerado do horário do local)');
            $table->string('titulo');
            $table->string('slug')->unique();
            $table->text('descricao')->nullable();
            $table->dateTime('inicia_em');
            $table->dateTime('termina_em')->nullable()->comment('Nulo = inicia_em + 6h');
            $table->string('preco_tipo', 20)->default('nao_informado')->comment('gratuito, pago, nao_informado');
            $table->unsignedInteger('preco_min')->nullable()->comment('Centavos');
            $table->unsignedInteger('preco_max')->nullable()->comment('Centavos');
            $table->string('link_ingresso')->nullable();
            $table->string('capa_path')->nullable();
            $table->string('status', 20)->default('rascunho')->comment('rascunho, publicado, cancelado');
            $table->dateTime('destaque_ate')->nullable();
            $table->string('fonte', 20)->default('manual')->comment('manual, instagram, parceiro');
            $table->string('fonte_url')->nullable();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('total_vou')->default(0);
            $table->unsignedInteger('total_talvez')->default(0);
            $table->unsignedInteger('total_visualizacoes')->default(0);
            $table->unsignedTinyInteger('termometro')->nullable()->comment('0 a 100, recalculado em fila');
            $table->dateTime('publicado_em')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['cidade_id', 'status', 'inicia_em']);
            $table->index(['local_id', 'inicia_em']);
            $table->index(['tipo', 'status', 'inicia_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
