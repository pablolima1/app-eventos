<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cidade_id')->constrained('cidades')->restrictOnDelete();
            $table->string('nome');
            $table->string('slug');
            $table->text('descricao')->nullable();
            $table->string('cep', 8)->nullable()->comment('Somente dígitos');
            $table->string('logradouro')->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro')->nullable();
            $table->geography('localizacao', subtype: 'point', srid: 4326);
            $table->string('instagram', 30)->nullable()->comment('Sem o @');
            $table->string('telefone', 15)->nullable()->comment('Somente dígitos');
            $table->string('capa_path')->nullable();
            $table->boolean('parceiro')->default(false);
            $table->boolean('verificado')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cidade_id', 'slug']);
            $table->spatialIndex('localizacao');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locais');
    }
};
