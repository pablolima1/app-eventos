<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\StatusPresenca;
use App\Enums\Visibilidade;
use Spatie\LaravelData\Data;

/**
 * PUT /api/v1/eventos/{slug}/presenca. Sem visibilidade, usa a padrão do perfil.
 */
final class PresencaFormData extends Data
{
    public function __construct(
        public StatusPresenca $status,
        public ?Visibilidade $visibilidade = null,
    ) {}
}
