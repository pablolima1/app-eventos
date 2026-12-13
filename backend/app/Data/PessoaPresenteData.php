<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\StatusPresenca;
use App\Models\Presenca;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelData\Data;

/**
 * Uma pessoa na lista "quem vai". Espera `user` carregado e `visitante_segue` selecionado.
 */
final class PessoaPresenteData extends Data
{
    public function __construct(
        public string $public_id,
        public string $nome,
        public ?string $instagram,
        public ?string $avatar_url,
        public StatusPresenca $status,
        public bool $voce_segue,
    ) {}

    public static function fromModel(Presenca $presenca): self
    {
        $user = $presenca->user;

        return new self(
            public_id: $user->public_id,
            nome: $user->name,
            instagram: $user->instagram,
            avatar_url: $user->avatar_path !== null ? Storage::url($user->avatar_path) : null,
            status: $presenca->status,
            voce_segue: (bool) ($presenca->getAttributes()['visitante_segue'] ?? false),
        );
    }
}
