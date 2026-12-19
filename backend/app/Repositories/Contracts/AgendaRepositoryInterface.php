<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\AgendaFiltrosData;
use App\Models\Evento;
use App\Models\Local;
use App\Models\User;
use App\Repositories\Eloquent\AgendaRepository;
use App\Support\Coordenadas;
use App\Support\JanelaAgenda;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

/**
 * Consultas da agenda pública do app (só eventos visíveis ao público).
 */
#[Bind(AgendaRepository::class)]
interface AgendaRepositoryInterface
{
    /**
     * Eventos publicados na janela de datas, em cidades ativas: os especiais e os horários de
     * funcionamento dos locais (fora de "hoje", que tem a faixa "Abertos agora", e sem `com_atracao`).
     * Com `centro`, só os locais a até `raioKm` dele, com a distância em `distancia_m`. Com
     * `cidadeId`, os locais dessa cidade vêm antes dos das vizinhas. Em cada grupo, destaques
     * vigentes primeiro, depois por dia; no dia, os especiais e depois os horários de funcionamento.
     * Com `visitante`, em cada grupo vêm antes os eventos aonde vão mais amigos dele (`amigos_vao`);
     * depois, os especiais por hora e os horários de funcionamento pelos mais confirmados.
     *
     * @return Paginator<int, Evento>
     */
    public function paginate(
        AgendaFiltrosData $filtros,
        JanelaAgenda $janela,
        ?Coordenadas $centro,
        int $raioKm,
        ?int $cidadeId,
        int $perPage,
        ?User $visitante = null,
    ): Paginator;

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
     * Locais com horário semanal ou horário especial por vir, em cidades ativas, com `cidade`,
     * `horarios` e as `excecoes` de ontem em diante. Com
     * `centro`, só os locais a até `raioKm` dele, com a distância em `distancia_m`.
     *
     * @return Collection<int, Local>
     */
    public function locaisComHorario(?Coordenadas $centro, int $raioKm): Collection;

    /**
     * Eventos publicados (especiais e noites de funcionamento) dos locais dentro da janela, por id
     * do local, em ordem de início. Com `local.cidade` e `categorias`.
     *
     * @param  list<int>  $localIds
     * @return array<int, list<Evento>>
     */
    public function eventosDaNoitePorLocal(array $localIds, JanelaAgenda $janela): array;
}
