<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A capa deixa de ser um caminho único e passa a guardar as versões geradas (WebP em várias larguras),
 * as dimensões e a cor predominante, usada como fundo enquanto a imagem carrega.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['eventos', 'locais'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn('capa_path');
            });

            Schema::table($tabela, function (Blueprint $table) {
                $table->json('capa')->nullable()->after('descricao')
                    ->comment('{pasta, cor, largura, altura, larguras}: ver App\Support\Imagem');
            });
        }
    }

    public function down(): void
    {
        foreach (['eventos', 'locais'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn('capa');
            });

            Schema::table($tabela, function (Blueprint $table) {
                $table->string('capa_path')->nullable();
            });
        }
    }
};
