<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_legais', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->comment('termos_uso, privacidade');
            $table->string('versao', 20);
            $table->longText('conteudo');
            $table->timestamp('publicado_em')->nullable();
            $table->timestamps();

            $table->unique(['tipo', 'versao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_legais');
    }
};
