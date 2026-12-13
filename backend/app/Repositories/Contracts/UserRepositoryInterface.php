<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ProvedorSocial;
use App\Models\User;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Container\Attributes\Bind;

#[Bind(UserRepository::class)]
interface UserRepositoryInterface
{
    public function findByTelefone(string $telefone): ?User;

    public function findByEmail(string $email): ?User;

    public function findByContaSocial(ProvedorSocial $provedor, string $provedorId): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * Atributos protegidos (ex.: datas de verificação) são gravados sem passar pelo Fillable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function forceUpdate(User $user, array $attributes): User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User;

    public function revogarTokenAtual(User $user): void;

    public function vincularContaSocial(User $user, ProvedorSocial $provedor, string $provedorId, ?string $email): void;

    public function criarToken(User $user, string $dispositivo): string;
}
