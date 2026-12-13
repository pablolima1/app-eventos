<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SugestaoEvento;
use App\Models\User;

/**
 * Toda a equipe (admin e moderador) analisa sugestões, como já faz com o cadastro de eventos.
 */
final class SugestaoEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function view(User $user, SugestaoEvento $sugestao): bool
    {
        return $user->papel->acessaPainel();
    }

    public function update(User $user, SugestaoEvento $sugestao): bool
    {
        return $user->papel->acessaPainel();
    }
}
