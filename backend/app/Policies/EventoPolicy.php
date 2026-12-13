<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PapelUsuario;
use App\Models\Evento;
use App\Models\User;

/**
 * A equipe (admin e moderador) cadastra, edita e duplica eventos. Só o admin exclui.
 */
final class EventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function create(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function update(User $user, Evento $evento): bool
    {
        return $user->papel->acessaPainel();
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $user->papel === PapelUsuario::Admin;
    }
}
