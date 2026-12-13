<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class GrupoPerfilData extends Data
{
    public function __construct(
        public string $chave,
        public string $label,
        public int $percentual,
    ) {}
}
