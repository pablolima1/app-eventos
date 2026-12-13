<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguidores', function (Blueprint $table) {
            $table->foreignId('seguidor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seguido_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['seguidor_id', 'seguido_id']);
            $table->index(['seguido_id', 'seguidor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguidores');
    }
};
