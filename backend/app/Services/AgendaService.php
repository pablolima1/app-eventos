<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\AgendaFiltrosData;
use App\Data\EventoResumoData;
use App\Data\LocalAbertoData;
use App\Data\PerfilPublicoData;
use App\Enums\PeriodoAgenda;
use App\Enums\TipoEvento;
use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\User;
use App\Repositories\Contracts\AgendaRepositoryInterface;
use App\Repositories\Contracts\CategoriaRepositoryInterface;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use App\Support\Coordenadas;
use App\Support\Funcionamento;
use App\Support\JanelaAgenda;
use App\Support\PerfilPublico;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Agenda pública do app: lista de eventos, locais abertos, página do evento e perfil do público.
 */
final class AgendaService
{
    public function __construct(
        private readonly AgendaRepositoryInterface $agendaRepository,
        private readonly PresencaRepositoryInterface $presencaRepository,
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
     * Com login, cada evento traz os amigos que vão, e os eventos com mais amigos sobem no dia.
     *
     * @return LengthAwarePaginator<int, EventoResumoData>
     *
     * @throws ModelNotFoundException quando a cidade não existe ou não está ativa
     */
    public function listar(AgendaFiltrosData $filtros, ?User $visitante = null): LengthAwarePaginator
    {
        [$centro, $raioKm, $cidadeId] = $this->regiao($filtros);
        $janela = JanelaAgenda::para($filtros->periodo, now(), config()->integer('eventos.hora_virada_do_dia'));
        $pagina = $this->agendaRepository->paginate($filtros, $janela, $centro, $raioKm, $cidadeId, AgendaFiltrosData::POR_PAGINA, $visitante);
        $amigos = $this->amigosPorEvento(array_values(array_map(fn (Evento $evento): int => $evento->id, $pagina->items())), $visitante);

        return $pagina->through(fn (Evento $evento): EventoResumoData => EventoResumoData::fromModel(
            $evento,
            $amigos === null ? null : ($amigos[$evento->id] ?? []),
        ));
    }

    /**
     * @param  list<int>  $eventoIds
     * @return array<int, list<User>>|null null sem login
     */
    private function amigosPorEvento(array $eventoIds, ?User $visitante): ?array
    {
        return $visitante === null ? null : $this->presencaRepository->friendsGoingByEvent($eventoIds, $visitante);
    }

    /**
     * Bares e restaurantes da região abertos agora ou que ainda abrem nesta noite, pelo horário
     * semanal (sem precisar de evento). Os da cidade escolhida vêm antes; em cada grupo, os
     * abertos primeiro (por nome) e depois os que abrem mais tarde (pela hora).
     *
     * Usa só a região dos filtros (cidade, ou latitude/longitude com raio).
     *
     * @return list<LocalAbertoData>
     *
     * @throws ModelNotFoundException quando a cidade não existe ou não está ativa
     */
    public function locaisAbertos(AgendaFiltrosData $filtros, ?User $visitante = null): array
    {
        [$centro, $raioKm, $cidadeId] = $this->regiao($filtros);
        $agora = CarbonImmutable::now();
        $horaVirada = config()->integer('eventos.hora_virada_do_dia');
        $situacoes = [];

        foreach ($this->agendaRepository->locaisComHorario($centro, $raioKm) as $local) {
            $funcionamento = Funcionamento::agora($local->horarios, $agora, $horaVirada, $local->excecoes);

            if ($funcionamento !== null) {
                $situacoes[] = [$local, $funcionamento];
            }
        }

        usort($situacoes, fn (array $a, array $b): int => [
            $cidadeId !== null && $a[0]->cidade_id !== $cidadeId,
            ! $a[1]->aberto,
            $a[1]->aberto ? 0 : $a[1]->abre->getTimestamp(),
            $a[0]->nome,
        ] <=> [
            $cidadeId !== null && $b[0]->cidade_id !== $cidadeId,
            ! $b[1]->aberto,
            $b[1]->aberto ? 0 : $b[1]->abre->getTimestamp(),
            $b[0]->nome,
        ]);

        $eventos = $this->agendaRepository->eventosDaNoitePorLocal(
            array_map(fn (array $situacao): int => $situacao[0]->id, $situacoes),
            JanelaAgenda::para(PeriodoAgenda::Hoje, $agora, $horaVirada),
        );
        $noites = [];

        foreach ($situacoes as [$local, $funcionamento]) {
            $noite = $this->noiteDoLocal($eventos[$local->id] ?? [], $funcionamento);

            // Sem a noite gerada (o agendador ainda não rodou), o local fica de fora até a próxima geração.
            if ($noite !== null) {
                $noites[] = [$local, $funcionamento, $noite];
            }
        }

        $amigos = $this->amigosPorEvento(array_map(fn (array $item): int => $item[2]->id, $noites), $visitante);

        // Com login, onde vão mais amigos sobe dentro do grupo (abertos agora ou abrindo mais tarde).
        if ($amigos !== null) {
            $posicao = array_flip(array_keys($noites));
            uksort($noites, fn (int $a, int $b): int => [
                $cidadeId !== null && $noites[$a][0]->cidade_id !== $cidadeId,
                ! $noites[$a][1]->aberto,
                -count($amigos[$noites[$a][2]->id] ?? []),
                $posicao[$a],
            ] <=> [
                $cidadeId !== null && $noites[$b][0]->cidade_id !== $cidadeId,
                ! $noites[$b][1]->aberto,
                -count($amigos[$noites[$b][2]->id] ?? []),
                $posicao[$b],
            ]);
        }

        return array_values(array_map(
            fn (array $item): LocalAbertoData => LocalAbertoData::fromLocal(
                $item[0],
                $item[1],
                $item[2],
                $amigos === null ? null : ($amigos[$item[2]->id] ?? []),
            ),
            $noites,
        ));
    }

    /**
     * A noite do horário atual: a de funcionamento que começa nele, senão o evento especial que
     * ocupou o horário.
     *
     * @param  list<Evento>  $eventos
     */
    private function noiteDoLocal(array $eventos, Funcionamento $funcionamento): ?Evento
    {
        $duracaoPadrao = config()->integer('eventos.duracao_padrao_horas');
        $cruza = fn (Evento $evento): bool => $evento->inicia_em < $funcionamento->fecha
            && ($evento->termina_em ?? $evento->inicia_em->addHours($duracaoPadrao)) > $funcionamento->abre;

        $funcionamentos = array_filter($eventos, fn (Evento $evento): bool => $evento->tipo === TipoEvento::Funcionamento && $cruza($evento));
        $especiais = array_filter($eventos, fn (Evento $evento): bool => $evento->tipo === TipoEvento::Especial && $cruza($evento));

        return array_values($funcionamentos)[0] ?? array_values($especiais)[0] ?? null;
    }

    /**
     * Região da busca: o ponto informado (perto de mim) ou o centro da cidade com o raio dela.
     * Sem nenhum dos dois, todas as cidades ativas.
     *
     * @return array{?Coordenadas, int, ?int} centro, raio em km e id da cidade escolhida
     *
     * @throws ModelNotFoundException quando a cidade não existe ou não está ativa
     */
    private function regiao(AgendaFiltrosData $filtros): array
    {
        $raioKm = $filtros->raio_km ?? config()->integer('eventos.raio_padrao_km');

        if ($filtros->latitude !== null && $filtros->longitude !== null) {
            return [new Coordenadas($filtros->latitude, $filtros->longitude), $raioKm, null];
        }

        if ($filtros->cidade !== null) {
            $cidade = $this->cidadeRepository->findActiveBySlug($filtros->cidade)
                ?? throw (new ModelNotFoundException)->setModel(Cidade::class);

            return [$cidade->localizacao, $cidade->raio_km, $cidade->id];
        }

        return [null, $raioKm, null];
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
