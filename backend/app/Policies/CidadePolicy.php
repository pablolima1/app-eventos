<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PapelUsuario;
use App\Models\Cidade;
use App\Models\User;

/**
 * Abrir uma cidade é decisão de expansão: só o admin cadastra, edita, ativa e exclui. A equipe consulta.
 */
final class CidadePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function create(User $user): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }

    public function update(User $user, Cidade $cidade): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }

    public function delete(User $user, Cidade $cidade): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }
}
