<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoEvento;
use App\Models\Atracao;
use App\Models\Evento;
use App\Models\LocalHorario;
use App\Models\Presenca;
use Spatie\LaravelData\Data;

/**
 * Página do evento no app (GET /api/v1/eventos/{slug}).
 * Espera as relações `local.cidade`, `local.horarios`, `categorias` e `atracoes` carregadas.
 * `minha_presenca` só vem quando a requisição tem token. Numa noite de funcionamento, a descrição é
 * a do local e `horarios` traz o horário da semana dele.
 */
final class EventoDetalheData extends Data
{
    /**
     * @param  list<AtracaoResumoData>  $atracoes
     * @param  list<LocalHorarioData>  $horarios
     */
    public function __construct(
        public EventoResumoData $evento,
        public ?string $descricao,
        public ?string $link_ingresso,
        public array $atracoes,
        public int $total_visualizacoes,
        public PerfilPublicoData $perfil_publico,
        public ?MinhaPresencaData $minha_presenca,
        public array $horarios = [],
    ) {}

    public static function fromModel(Evento $evento, PerfilPublicoData $perfilPublico, ?Presenca $minhaPresenca = null): self
    {
        $funcionamento = $evento->tipo === TipoEvento::Funcionamento;

        return new self(
            evento: EventoResumoData::fromModel($evento),
            descricao: $evento->descricao ?? ($funcionamento ? $evento->local->descricao : null),
            link_ingresso: $evento->link_ingresso,
            atracoes: array_values($evento->atracoes->map(fn (Atracao $a): AtracaoResumoData => AtracaoResumoData::fromModel($a))->all()),
            total_visualizacoes: $evento->total_visualizacoes,
            perfil_publico: $perfilPublico,
            minha_presenca: $minhaPresenca !== null ? MinhaPresencaData::fromModel($minhaPresenca) : null,
            horarios: $funcionamento
                ? array_values($evento->local->horarios->map(fn (LocalHorario $h): LocalHorarioData => LocalHorarioData::fromModel($h))->all())
                : [],
        );
    }
}
