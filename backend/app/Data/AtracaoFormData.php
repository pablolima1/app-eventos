<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAtracao;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar uma atração. Tipo TS: App.Data.AtracaoFormData
 */
final class AtracaoFormData extends Data
{
    public function __construct(
        public string $nome,
        public TipoAtracao $tipo,
        public ?string $instagram,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'tipo' => $this->tipo,
            'instagram' => $this->instagram,
        ];
    }
}
