<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PapelUsuario;
use App\Enums\TipoEvento;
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

    /**
     * Noites de funcionamento são geradas do horário do local: muda-se o horário, não a noite.
     */
    public function update(User $user, Evento $evento): bool
    {
        return $user->papel->acessaPainel() && $evento->tipo === TipoEvento::Especial;
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $user->papel === PapelUsuario::Admin && $evento->tipo === TipoEvento::Especial;
    }
}
