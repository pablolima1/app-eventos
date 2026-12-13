<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAtracao;
use App\Models\Atracao;
use Spatie\LaravelData\Data;

final class AtracaoResumoData extends Data
{
    public function __construct(
        public string $slug,
        public string $nome,
        public TipoAtracao $tipo,
        public ?string $instagram,
    ) {}

    public static function fromModel(Atracao $atracao): self
    {
        return new self(slug: $atracao->slug, nome: $atracao->nome, tipo: $atracao->tipo, instagram: $atracao->instagram);
    }
}
