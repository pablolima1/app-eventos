<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Genero;
use App\Enums\Visibilidade;
use App\Models\User;
use App\Support\Telefone;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\Data;

/**
 * Perfil do próprio usuário no app (GET /api/v1/eu). Só o dono vê telefone e data de nascimento.
 * Espera a relação `cidade` carregada (ou cidade_id nulo).
 *
 * `termos_pendentes`: há termos de uso ou política de privacidade em vigor que a pessoa ainda não aceitou.
 */
final class PerfilData extends Data
{
    public function __construct(
        public string $public_id,
        public string $nome,
        public ?string $email,
        public ?string $telefone,
        public ?string $data_nascimento,
        public ?Genero $genero,
        public ?string $instagram,
        public ?string $bio,
        public ?string $avatar_url,
        public ?string $cidade,
        public Visibilidade $visibilidade_padrao,
        public bool $perfil_completo,
        public bool $termos_pendentes,
    ) {}

    public static function fromModel(User $user, bool $termosPendentes): self
    {
        return new self(
            public_id: $user->public_id,
            nome: $user->name,
            email: $user->email,
            telefone: $user->telefone !== null ? Telefone::format($user->telefone) : null,
            data_nascimento: $user->data_nascimento?->toDateString(),
            genero: $user->genero,
            instagram: $user->instagram,
            bio: $user->bio,
            avatar_url: $user->avatar_path !== null ? Storage::url($user->avatar_path) : null,
            cidade: $user->cidade_id !== null ? $user->cidade?->slug : null,
            visibilidade_padrao: $user->visibilidade_padrao,
            perfil_completo: self::completo($user),
            termos_pendentes: $termosPendentes,
        );
    }

    /**
     * Nome, data de nascimento e gênero são exigidos para confirmar presença.
     */
    public static function completo(User $user): bool
    {
        return $user->name !== '' && $user->data_nascimento !== null && $user->genero !== null;
    }
}
