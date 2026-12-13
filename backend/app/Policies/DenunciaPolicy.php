<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Denuncia;
use App\Models\User;

/**
 * Toda a equipe (admin e moderador) analisa e decide denúncias.
 */
final class DenunciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->papel->acessaPainel();
    }

    public function view(User $user, Denuncia $denuncia): bool
    {
        return $user->papel->acessaPainel();
    }

    public function update(User $user, Denuncia $denuncia): bool
    {
        return $user->papel->acessaPainel();
    }
}
