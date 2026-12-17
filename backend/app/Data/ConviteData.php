<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\User;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * Quem mandou o link de convite, visto sem login. Só o primeiro nome e a foto: nada de bio, Instagram ou presenças.
 */
final class ConviteData extends Data
{
    public function __construct(
        public string $public_id,
        public string $primeiro_nome,
        public ?string $avatar_url,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            public_id: $user->public_id,
            primeiro_nome: Str::before(trim($user->name), ' ') ?: 'Alguém',
            avatar_url: $user->avatarUrl(),
        );
    }
}
