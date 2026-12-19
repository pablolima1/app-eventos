<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\AgendaFiltrosData;
use App\Models\Evento;
use App\Models\Local;
use App\Repositories\Eloquent\AgendaRepository;
use App\Support\Coordenadas;
use App\Support\JanelaAgenda;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas da agenda pública do app (só eventos visíveis ao público).
 */
#[Bind(AgendaRepository::class)]
interface AgendaRepositoryInterface
{
    /**
     * Eventos publicados na janela de datas, em cidades ativas. Com `centro`, só os locais a até
     * `raioKm` dele, com a distância em `distancia_m`. Com `cidadeId`, os locais dessa cidade vêm antes
     * dos das vizinhas. Em cada grupo, destaques vigentes primeiro, depois por data.
     *
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginate(
        AgendaFiltrosData $filtros,
        JanelaAgenda $janela,
        ?Coordenadas $centro,
        int $raioKm,
        ?int $cidadeId,
        int $perPage,
    ): LengthAwarePaginator;

    /**
     * Evento publicado ou cancelado (quem confirmou presença precisa ver o cancelamento),
     * com local, cidade, categorias e atrações.
     */
    public function findVisivelBySlug(string $slug): ?Evento;

    /**
     * Presenças (vou e talvez) agrupadas para o perfil do público.
     *
     * @return array{generos: array<string, int>, idades: array<int, int>}
     */
    public function contagemDoPublico(Evento $evento): array;

    /**
     * Locais com horário semanal cadastrado, em cidades ativas, com `cidade` e `horarios`. Com
     * `centro`, só os locais a até `raioKm` dele, com a distância em `distancia_m`.
     *
     * @return Collection<int, Local>
     */
    public function locaisComHorario(?Coordenadas $centro, int $raioKm): Collection;

    /**
     * Primeiro evento publicado de cada local dentro da janela, indexado pelo id do local.
     *
     * @param  list<int>  $localIds
     * @return array<int, Evento>
     */
    public function primeiroEventoPorLocal(array $localIds, JanelaAgenda $janela): array;
}
