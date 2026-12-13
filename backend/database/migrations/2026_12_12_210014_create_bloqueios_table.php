<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O bloqueio vale nos dois sentidos: as consultas checam (bloqueador, bloqueado) e (bloqueado, bloqueador).
     */
    public function up(): void
    {
        Schema::create('bloqueios', function (Blueprint $table) {
            $table->foreignId('bloqueador_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bloqueado_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['bloqueador_id', 'bloqueado_id']);
            $table->index(['bloqueado_id', 'bloqueador_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueios');
    }
};
