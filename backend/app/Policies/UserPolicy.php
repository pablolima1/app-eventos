<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Toda a equipe (admin e moderador) consulta as contas: a moderação precisa achar quem foi denunciado.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }
}
