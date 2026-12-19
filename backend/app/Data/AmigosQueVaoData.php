<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * Amigos de quem está logado que vão ao evento (quem ele segue, com a presença visível para ele).
 * `pessoas` traz só os primeiros, para o card; `total` conta todos.
 */
final class AmigosQueVaoData extends Data
{
    public const int NO_CARD = 3;

    /**
     * @param  list<AmigoData>  $pessoas
     */
    public function __construct(
        public int $total,
        public array $pessoas,
    ) {}

    /**
     * @param  list<User>  $amigos
     */
    public static function fromUsers(array $amigos): self
    {
        return new self(
            total: count($amigos),
            pessoas: array_map(
                fn (User $user): AmigoData => AmigoData::fromModel($user),
                array_slice($amigos, 0, self::NO_CARD),
            ),
        );
    }
}
