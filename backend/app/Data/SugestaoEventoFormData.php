<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PrecoTipo;
use App\Enums\RelacaoSugestao;
use Spatie\LaravelData\Data;

/**
 * Formulário "Divulgue seu evento" do app. Tipo TS: App.Data.SugestaoEventoFormData
 *
 * `cidade` é o slug de uma cidade ativa. Datas no formato do input datetime-local ("2026-12-20T21:00").
 * `preco_min` em centavos.
 */
final class SugestaoEventoFormData extends Data
{
    public function __construct(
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
        public string $contato_nome,
        public string $contato_telefone,
    ) {}
}
