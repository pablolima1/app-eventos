<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * Amigo no card do evento: o suficiente para o avatar e o nome.
 */
final class AmigoData extends Data
{
    public function __construct(
        public string $public_id,
        public string $nome,
        public ?string $avatar_url,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            public_id: $user->public_id,
            nome: $user->name,
            avatar_url: $user->avatarUrl(),
        );
    }
}
