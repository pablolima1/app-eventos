<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ProvedorSocial;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class UserRepository implements UserRepositoryInterface
{
    public function findByTelefone(string $telefone): ?User
    {
        return User::query()->where('telefone', $telefone)->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', mb_strtolower($email))->first();
    }

    public function findByContaSocial(ProvedorSocial $provedor, string $provedorId): ?User
    {
        return User::query()
            ->whereHas('contasSociais', fn (Builder $query) => $query
                ->where('provedor', $provedor)
                ->where('provedor_id', $provedorId))
            ->first();
    }

    public function create(array $attributes): User
    {
        // refresh(): traz as colunas com valor padrão do banco (o modo estrito acusa atributo ausente).
        return User::query()->create($attributes)->refresh();
    }

    public function forceUpdate(User $user, array $attributes): User
    {
        $user->forceFill($attributes)->save();

        return $user;
    }

    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);

        return $user;
    }

    public function revogarTokenAtual(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function vincularContaSocial(User $user, ProvedorSocial $provedor, string $provedorId, ?string $email): void
    {
        $user->contasSociais()->create(['provedor' => $provedor, 'provedor_id' => $provedorId, 'email' => $email]);
    }

    public function criarToken(User $user, string $dispositivo): string
    {
        return $user->createToken($dispositivo)->plainTextToken;
    }

    public function carregarParaExportacao(User $user): User
    {
        return $user->load([
            'cidade',
            'presencas' => fn ($query) => $query->with('evento.local')->latest(),
            'consentimentos' => fn ($query) => $query->with('documentoLegal')->oldest('aceito_em'),
            'contasSociais',
            'seguindo' => fn ($query) => $query->withTrashed(),
            'locaisSeguidos',
            'bloqueados' => fn ($query) => $query->withTrashed(),
        ]);
    }

    public function removerVinculos(User $user): void
    {
        DB::table('curtidas_presenca')->where('user_id', $user->id)->delete();
        DB::table('seguidores')->where('seguidor_id', $user->id)->orWhere('seguido_id', $user->id)->delete();
        DB::table('bloqueios')->where('bloqueador_id', $user->id)->orWhere('bloqueado_id', $user->id)->delete();
        $user->locaisSeguidos()->detach();
        $user->contasSociais()->delete();
        $user->tokens()->delete();
    }

    public function anonimizarEExcluir(User $user): void
    {
        $user->forceFill([
            'name' => 'Conta excluída',
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'telefone' => null,
            'telefone_verificado_em' => null,
            'data_nascimento' => null,
            'genero' => null,
            'instagram' => null,
            'bio' => null,
            'avatar_path' => null,
            'cidade_id' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'remember_token' => null,
        ])->save();

        $user->delete();
    }
}
