<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Local;
use App\Models\LocalExcecao;
use App\Models\LocalHorario;
use Spatie\LaravelData\Data;

/**
 * Local enviado ao painel (listagem e edição). Tipo TS: App.Data.LocalData
 *
 * Espera o local com a relação `cidade` carregada e, na listagem, `eventos_count`. Os horários só
 * vêm na edição (com `horarios` carregado).
 */
final class LocalData extends Data
{
    public function __construct(
        public int $id,
        public int $cidade_id,
        public string $cidade_nome,
        public string $nome,
        public string $slug,
        public ?string $descricao,
        public ?string $cep,
        public ?string $logradouro,
        public ?string $numero,
        public ?string $bairro,
        public float $latitude,
        public float $longitude,
        public ?string $instagram,
        public ?string $telefone,
        public bool $parceiro,
        public bool $verificado,
        public ?int $eventos_count,
        /** @var list<LocalHorarioData> */
        public array $horarios = [],
        /** @var list<LocalExcecaoData> */
        public array $excecoes = [],
    ) {}

    public static function fromModel(Local $local): self
    {
        // withCount() só existe na listagem; getAttribute() acusaria atributo ausente (modo estrito).
        $eventosCount = $local->getAttributes()['eventos_count'] ?? null;

        return new self(
            id: $local->id,
            cidade_id: $local->cidade_id,
            cidade_nome: $local->cidade->nome,
            nome: $local->nome,
            slug: $local->slug,
            descricao: $local->descricao,
            cep: $local->cep,
            logradouro: $local->logradouro,
            numero: $local->numero,
            bairro: $local->bairro,
            latitude: $local->localizacao->latitude,
            longitude: $local->localizacao->longitude,
            instagram: $local->instagram,
            telefone: $local->telefone,
            parceiro: $local->parceiro,
            verificado: $local->verificado,
            eventos_count: is_numeric($eventosCount) ? (int) $eventosCount : null,
            horarios: $local->relationLoaded('horarios')
                ? array_values($local->horarios->map(fn (LocalHorario $horario): LocalHorarioData => LocalHorarioData::fromModel($horario))->all())
                : [],
            excecoes: $local->relationLoaded('excecoes')
                ? array_values($local->excecoes->map(fn (LocalExcecao $excecao): LocalExcecaoData => LocalExcecaoData::fromModel($excecao))->all())
                : [],
        );
    }
}
