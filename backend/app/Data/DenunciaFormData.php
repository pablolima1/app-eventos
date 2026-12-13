<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MotivoDenuncia;
use App\Enums\TipoAlvoDenuncia;
use Spatie\LaravelData\Data;

/**
 * Denúncia feita pelo app (POST /api/v1/denuncias). `alvo` é o public_id da pessoa ou o slug do evento.
 */
final class DenunciaFormData extends Data
{
    public function __construct(
        public TipoAlvoDenuncia $tipo,
        public string $alvo,
        public MotivoDenuncia $motivo,
        public ?string $descricao = null,
    ) {}
}
