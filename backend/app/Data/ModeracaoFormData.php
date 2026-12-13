<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAcaoModeracao;
use Spatie\LaravelData\Data;

/**
 * Decisão sobre uma denúncia. `acao` nula = resolver sem punição (ex.: o problema já foi corrigido).
 * `dias` só vale para suspensão.
 */
final class ModeracaoFormData extends Data
{
    public function __construct(
        public ?TipoAcaoModeracao $acao,
        public string $motivo,
        public ?int $dias = null,
    ) {}
}
