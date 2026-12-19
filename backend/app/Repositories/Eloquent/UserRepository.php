<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\UsuarioFiltrosData;
use App\Enums\PapelUsuario;
use App\Enums\ProvedorSocial;
use App\Enums\StatusUsuario;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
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

    public function findActiveByPublicId(string $publicId): ?User
    {
        return User::query()
            ->where('public_id', $publicId)
            ->where('status', StatusUsuario::Ativo)
            ->first();
    }

    public function isBlockedBetween(User $a, User $b): bool
    {
        return DB::table('bloqueios')
            ->where(fn (QueryBuilder $query) => $query->where('bloqueador_id', $a->id)->where('bloqueado_id', $b->id))
            ->orWhere(fn (QueryBuilder $query) => $query->where('bloqueador_id', $b->id)->where('bloqueado_id', $a->id))
            ->exists();
    }

    public function follows(User $seguidor, User $seguido): bool
    {
        return DB::table('seguidores')
            ->where('seguidor_id', $seguidor->id)
            ->where('seguido_id', $seguido->id)
            ->exists();
    }

    public function follow(User $seguidor, User $seguido): void
    {
        DB::table('seguidores')->insertOrIgnore(['seguidor_id' => $seguidor->id, 'seguido_id' => $seguido->id, 'created_at' => now()]);
    }

    public function unfollow(User $seguidor, User $seguido): void
    {
        DB::table('seguidores')->where('seguidor_id', $seguidor->id)->where('seguido_id', $seguido->id)->delete();
    }

    public function block(User $bloqueador, User $bloqueado): void
    {
        DB::table('bloqueios')->insertOrIgnore(['bloqueador_id' => $bloqueador->id, 'bloqueado_id' => $bloqueado->id, 'created_at' => now()]);
        $this->unfollow($bloqueador, $bloqueado);
        $this->unfollow($bloqueado, $bloqueador);
    }

    public function unblock(User $bloqueador, User $bloqueado): void
    {
        DB::table('bloqueios')->where('bloqueador_id', $bloqueador->id)->where('bloqueado_id', $bloqueado->id)->delete();
    }

    public function paginateForPanel(UsuarioFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->with(['cidade', 'contasSociais'])
            ->withCount('presencas')
            ->when($filtros->busca, fn (Builder $query, string $busca) => $query->where(
                fn (Builder $query) => $query->where('name', 'like', "%{$busca}%")
                    ->orWhere('email', 'like', "%{$busca}%")
                    ->orWhere('instagram', 'like', '%'.ltrim($busca, '@').'%'),
            ))
            ->when($filtros->status, fn (Builder $query, StatusUsuario $status) => $query->where('status', $status))
            ->when($filtros->papel, fn (Builder $query, PapelUsuario $papel) => $query->where('papel', $papel))
            ->orderBy($filtros->ordenar->value, $filtros->direcao->value)
            ->orderBy('id', $filtros->direcao->value)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateFollowing(User $user, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->select('users.*')
            ->selectRaw('1 as voce_segue')
            ->selectRaw(
                'EXISTS (SELECT 1 FROM seguidores volta WHERE volta.seguidor_id = users.id AND volta.seguido_id = ?) as segue_voce',
                [$user->id],
            )
            ->join('seguidores', 'seguidores.seguido_id', '=', 'users.id')
            ->where('seguidores.seguidor_id', $user->id)
            ->where('users.status', StatusUsuario::Ativo)
            ->orderByDesc('seguidores.created_at')
            ->paginate($perPage);
    }

    public function paginateFollowers(User $user, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->select('users.*')
            ->selectRaw('1 as segue_voce')
            ->selectRaw(
                'EXISTS (SELECT 1 FROM seguidores ida WHERE ida.seguidor_id = ? AND ida.seguido_id = users.id) as voce_segue',
                [$user->id],
            )
            ->join('seguidores', 'seguidores.seguidor_id', '=', 'users.id')
            ->where('seguidores.seguido_id', $user->id)
            ->where('users.status', StatusUsuario::Ativo)
            ->orderByDesc('seguidores.created_at')
            ->paginate($perPage);
    }

    public function paginateBlocked(User $user, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->select('users.*')
            ->join('bloqueios', 'bloqueios.bloqueado_id', '=', 'users.id')
            ->where('bloqueios.bloqueador_id', $user->id)
            ->orderByDesc('bloqueios.created_at')
            ->paginate($perPage);
    }

    public function revokeAllTokens(User $user): void
    {
        $user->tokens()->delete();
    }
}
