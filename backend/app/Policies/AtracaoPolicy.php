<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PapelUsuario;
use App\Models\Atracao;
use App\Models\User;

/**
 * A equipe (admin e moderador) cadastra e edita atrações. Só o admin exclui.
 */
final class AtracaoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function create(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function update(User $user, Atracao $atracao): bool
    {
        return $user->papel->acessaPainel();
    }

    public function delete(User $user, Atracao $atracao): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }
}
