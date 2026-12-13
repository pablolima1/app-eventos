<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Genero;
use App\Enums\Visibilidade;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Alteração do perfil pelo app (PATCH /api/v1/eu). Campo ausente = não altera.
 */
final class PerfilFormData extends Data
{
    public function __construct(
        public string|Optional $nome = new Optional,
        public string|Optional $data_nascimento = new Optional,
        public Genero|Optional $genero = new Optional,
        public string|null|Optional $instagram = new Optional,
        public string|null|Optional $bio = new Optional,
        public string|null|Optional $cidade = new Optional,
        public Visibilidade|Optional $visibilidade_padrao = new Optional,
    ) {}
}
