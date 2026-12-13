<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Atracao;
use App\Models\Evento;
use App\Models\Presenca;
use Spatie\LaravelData\Data;

/**
 * Página do evento no app (GET /api/v1/eventos/{slug}).
 * Espera as relações `local.cidade`, `categorias` e `atracoes` carregadas.
 * `minha_presenca` só vem quando a requisição tem token.
 */
final class EventoDetalheData extends Data
{
    /**
     * @param  list<AtracaoResumoData>  $atracoes
     */
    public function __construct(
        public EventoResumoData $evento,
        public ?string $descricao,
        public ?string $link_ingresso,
        public array $atracoes,
        public int $total_visualizacoes,
        public PerfilPublicoData $perfil_publico,
        public ?MinhaPresencaData $minha_presenca,
    ) {}

    public static function fromModel(Evento $evento, PerfilPublicoData $perfilPublico, ?Presenca $minhaPresenca = null): self
    {
        return new self(
            evento: EventoResumoData::fromModel($evento),
            descricao: $evento->descricao,
            link_ingresso: $evento->link_ingresso,
            atracoes: array_values($evento->atracoes->map(fn (Atracao $a): AtracaoResumoData => AtracaoResumoData::fromModel($a))->all()),
            total_visualizacoes: $evento->total_visualizacoes,
            perfil_publico: $perfilPublico,
            minha_presenca: $minhaPresenca !== null ? MinhaPresencaData::fromModel($minhaPresenca) : null,
        );
    }
}
