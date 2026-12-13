<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->char('uf', 2);
            $table->geography('localizacao', subtype: 'point', srid: 4326)->comment('Centro da cidade');
            $table->unsignedSmallInteger('raio_km')->default(25)->comment('Área atendida a partir do centro');
            $table->boolean('ativa')->default(false);
            $table->timestamps();

            $table->spatialIndex('localizacao');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cidades');
    }
};
