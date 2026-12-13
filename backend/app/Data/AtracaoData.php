<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAtracao;
use App\Models\Atracao;
use Spatie\LaravelData\Data;

/**
 * Atração enviada ao painel. Tipo TS: App.Data.AtracaoData
 */
final class AtracaoData extends Data
{
    public function __construct(
        public int $id,
        public string $nome,
        public string $slug,
        public TipoAtracao $tipo,
        public ?string $instagram,
        public ?int $eventos_count,
    ) {}

    public static function fromModel(Atracao $atracao): self
    {
        // withCount() só existe na listagem; getAttribute() acusaria atributo ausente (modo estrito).
        $eventosCount = $atracao->getAttributes()['eventos_count'] ?? null;

        return new self(
            id: $atracao->id,
            nome: $atracao->nome,
            slug: $atracao->slug,
            tipo: $atracao->tipo,
            instagram: $atracao->instagram,
            eventos_count: is_numeric($eventosCount) ? (int) $eventosCount : null,
        );
    }
}
