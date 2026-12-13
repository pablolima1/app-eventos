<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PrecoTipo;
use App\Enums\RelacaoSugestao;
use App\Enums\StatusSugestao;
use App\Models\SugestaoEvento;
use Spatie\LaravelData\Data;

/**
 * Sugestão na fila do painel. Espera `cidade` carregada (e `analista`, quando já analisada).
 */
final class SugestaoEventoData extends Data
{
    public function __construct(
        public int $id,
        public string $cidade,
        public string $local_nome,
        public string $titulo,
        public ?string $descricao,
        public string $inicia_em,
        public ?string $termina_em,
        public PrecoTipo $preco_tipo,
        public ?int $preco_min,
        public ?string $link,
        public RelacaoSugestao $relacao,
        public string $relacao_label,
        public string $contato_nome,
        public string $contato_telefone,
        public StatusSugestao $status,
        public string $status_label,
        public ?int $evento_id,
        public ?string $motivo_recusa,
        public ?string $analisada_por,
        public ?string $analisada_em,
        public string $enviada_em,
    ) {}

    public static function fromModel(SugestaoEvento $sugestao): self
    {
        return new self(
            id: $sugestao->id,
            cidade: $sugestao->cidade->nome,
            local_nome: $sugestao->local_nome,
            titulo: $sugestao->titulo,
            descricao: $sugestao->descricao,
            inicia_em: $sugestao->inicia_em->toIso8601String(),
            termina_em: $sugestao->termina_em?->toIso8601String(),
            preco_tipo: $sugestao->preco_tipo,
            preco_min: $sugestao->preco_min,
            link: $sugestao->link,
            relacao: $sugestao->relacao,
            relacao_label: $sugestao->relacao->label(),
            contato_nome: $sugestao->contato_nome,
            contato_telefone: $sugestao->contato_telefone,
            status: $sugestao->status,
            status_label: $sugestao->status->label(),
            evento_id: $sugestao->evento_id,
            motivo_recusa: $sugestao->motivo_recusa,
            analisada_por: $sugestao->relationLoaded('analista') ? $sugestao->analista?->name : null,
            analisada_em: $sugestao->analisada_em?->toIso8601String(),
            enviada_em: ($sugestao->created_at ?? now())->toIso8601String(),
        );
    }
}
