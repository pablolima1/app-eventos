<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\Data;

/**
 * Outra pessoa vista por quem está logado (perfil, "seguindo", "bloqueados"). Nunca traz contato,
 * idade ou gênero.
 */
final class PessoaData extends Data
{
    public function __construct(
        public string $public_id,
        public string $nome,
        public ?string $avatar_url,
        public ?string $instagram,
        public ?string $bio,
        public bool $voce_segue,
        public bool $segue_voce,
    ) {}

    /**
     * Nas listas, `voce_segue` e `segue_voce` vêm calculados na consulta (ausentes = falso).
     */
    public static function fromModel(User $user): self
    {
        $atributos = $user->getAttributes();

        return self::comRelacao(
            $user,
            voceSegue: (bool) ($atributos['voce_segue'] ?? false),
            segueVoce: (bool) ($atributos['segue_voce'] ?? false),
        );
    }

    public static function comRelacao(User $user, bool $voceSegue, bool $segueVoce): self
    {
        return new self(
            public_id: $user->public_id,
            nome: $user->name,
            avatar_url: $user->avatar_path !== null ? Storage::url($user->avatar_path) : null,
            instagram: $user->instagram,
            bio: $user->bio,
            voce_segue: $voceSegue,
            segue_voce: $segueVoce,
        );
    }
}
