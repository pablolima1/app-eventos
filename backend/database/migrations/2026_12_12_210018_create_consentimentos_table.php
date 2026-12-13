<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consentimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('documento_legal_id')->constrained('documentos_legais')->restrictOnDelete();
            $table->timestamp('aceito_em');
            $table->string('ip', 45)->nullable();

            $table->unique(['user_id', 'documento_legal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentimentos');
    }
};
