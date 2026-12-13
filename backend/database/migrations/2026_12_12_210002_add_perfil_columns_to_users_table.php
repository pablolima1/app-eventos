<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usuários do app entram por Google ou telefone: e-mail e senha passam a ser opcionais.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('public_id')->unique()->after('id')->comment('Identificador exposto na API');
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('telefone', 15)->nullable()->unique()->after('email')->comment('Somente dígitos: DDD + número');
            $table->timestamp('telefone_verificado_em')->nullable()->after('telefone');
            $table->date('data_nascimento')->nullable()->after('telefone_verificado_em')->comment('Nunca sai pela API');
            $table->string('genero', 20)->nullable()->after('data_nascimento');
            $table->string('instagram', 30)->nullable()->after('genero')->comment('Sem o @');
            $table->string('bio', 160)->nullable()->after('instagram');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->foreignId('cidade_id')->nullable()->after('avatar_path')->constrained('cidades')->nullOnDelete();
            $table->string('visibilidade_padrao', 20)->default('anonima')->after('cidade_id');
            $table->string('papel', 20)->default('usuario')->after('visibilidade_padrao');
            $table->string('status', 20)->default('ativo')->after('papel');
            $table->timestamp('suspenso_ate')->nullable()->after('status');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cidade_id');
            $table->dropUnique(['public_id']);
            $table->dropUnique(['telefone']);
            $table->dropColumn([
                'public_id', 'telefone', 'telefone_verificado_em', 'data_nascimento', 'genero', 'instagram',
                'bio', 'avatar_path', 'visibilidade_padrao', 'papel', 'status', 'suspenso_ate', 'deleted_at',
            ]);
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
