<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PapelUsuario;
use App\Models\Local;
use App\Models\User;

/**
 * A equipe (admin e moderador) cadastra e edita locais. Só o admin exclui.
 */
final class LocalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function create(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function update(User $user, Local $local): bool
    {
        return $user->papel->acessaPainel();
    }

    public function delete(User $user, Local $local): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }
}
