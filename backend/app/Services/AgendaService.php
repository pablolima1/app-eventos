<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\AgendaFiltrosData;
use App\Data\PerfilPublicoData;
use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\Evento;
use App\Repositories\Contracts\AgendaRepositoryInterface;
use App\Repositories\Contracts\CategoriaRepositoryInterface;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Support\Coordenadas;
use App\Support\JanelaAgenda;
use App\Support\PerfilPublico;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Agenda pública do app: lista de eventos, página do evento e perfil do público.
 */
final class AgendaService
{
    public function __construct(
        private readonly AgendaRepositoryInterface $agendaRepository,
        private readonly CidadeRepositoryInterface $cidadeRepository,
        private readonly CategoriaRepositoryInterface $categoriaRepository,
    ) {}

    /**
     * @return Collection<int, Cidade>
     */
    public function cidades(): Collection
    {
        return $this->cidadeRepository->allActive();
    }

    /**
     * @return Collection<int, Categoria>
     */
    public function categorias(): Collection
    {
        return $this->categoriaRepository->allOrderedByName();
    }

    /**
     * Região da busca: o ponto informado (perto de mim) ou o centro da cidade com o raio dela.
     * Com a cidade, os eventos dela vêm antes dos das vizinhas no raio. Sem nenhum dos dois, todas as cidades ativas.
     *
     * @return LengthAwarePaginator<int, Evento>
     *
     * @throws ModelNotFoundException quando a cidade não existe ou não está ativa
     */
    public function listar(AgendaFiltrosData $filtros): LengthAwarePaginator
    {
        $centro = null;
        $cidadeId = null;
        $raioKm = $filtros->raio_km ?? config()->integer('eventos.raio_padrao_km');

        if ($filtros->latitude !== null && $filtros->longitude !== null) {
            $centro = new Coordenadas($filtros->latitude, $filtros->longitude);
        } elseif ($filtros->cidade !== null) {
            $cidade = $this->cidadeRepository->findActiveBySlug($filtros->cidade)
                ?? throw (new ModelNotFoundException)->setModel(Cidade::class);
            $centro = $cidade->localizacao;
            $raioKm = $cidade->raio_km;
            $cidadeId = $cidade->id;
        }

        $janela = JanelaAgenda::para($filtros->periodo, now(), config()->integer('eventos.hora_virada_do_dia'));

        return $this->agendaRepository->paginate($filtros, $janela, $centro, $raioKm, $cidadeId, AgendaFiltrosData::POR_PAGINA);
    }

    /**
     * @throws ModelNotFoundException
     */
    public function evento(string $slug): Evento
    {
        return $this->agendaRepository->findVisivelBySlug($slug)
            ?? throw (new ModelNotFoundException)->setModel(Evento::class, [$slug]);
    }

    public function perfilPublico(Evento $evento): PerfilPublicoData
    {
        $contagem = $this->agendaRepository->contagemDoPublico($evento);

        return PerfilPublicoData::fromArray(
            PerfilPublico::fromConfig()->calcular($contagem['generos'], $contagem['idades']),
        );
    }
}
