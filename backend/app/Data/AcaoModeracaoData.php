<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoAcaoModeracao;
use App\Models\AcaoModeracao;
use Spatie\LaravelData\Data;

/**
 * Item do histórico de moderação de um alvo. Espera `moderador` carregado.
 */
final class AcaoModeracaoData extends Data
{
    public function __construct(
        public TipoAcaoModeracao $acao,
        public string $acao_label,
        public string $motivo,
        public ?string $moderador_nome,
        public string $criada_em,
    ) {}

    public static function fromModel(AcaoModeracao $acao): self
    {
        return new self(
            acao: $acao->acao,
            acao_label: $acao->acao->label(),
            motivo: $acao->motivo,
            moderador_nome: $acao->moderador?->name,
            criada_em: $acao->created_at?->toIso8601String() ?? '',
        );
    }
}
