<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ProvedorSocial;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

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
}
