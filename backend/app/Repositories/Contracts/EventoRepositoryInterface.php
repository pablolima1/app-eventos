<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\EventoFiltrosData;
use App\Models\Evento;
use App\Models\Local;
use App\Repositories\Eloquent\EventoRepository;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Acesso a dados de eventos. Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(EventoRepository::class)]
interface EventoRepositoryInterface
{
    /**
     * Eventos especiais (os de funcionamento são gerados e ficam fora) com busca, filtros e paginação,
     * com local e cidade carregados.
     * Próximos em ordem cronológica; passados do mais recente para o mais antigo.
     *
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginate(EventoFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Evento;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Evento $evento, array $attributes): Evento;

    public function delete(Evento $evento): void;

    public function slugExists(string $slug): bool;

    /**
     * @param  list<int>  $categoriaIds
     */
    public function syncCategorias(Evento $evento, array $categoriaIds): void;

    /**
     * @param  list<int>  $atracaoIds  Na ordem de apresentação
     */
    public function syncAtracoes(Evento $evento, array $atracaoIds): void;

    /**
     * Noites de funcionamento do local que ainda não terminaram em `desde`, com `presencas_count`.
     *
     * @return Collection<int, Evento>
     */
    public function funcionamentosDesde(Local $local, CarbonImmutable $desde): Collection;

    /**
     * Eventos especiais publicados no local que cruzam o intervalo.
     *
     * @return Collection<int, Evento>
     */
    public function especiaisPublicadosEntre(Local $local, CarbonImmutable $de, CarbonImmutable $ate): Collection;

    /**
     * Passa as presenças de um evento para outro. Quem já tinha presença no destino fica com a de lá.
     */
    public function moverPresencas(Evento $de, Evento $para): void;

    /**
     * Apaga de vez (sem soft delete), para o slug da noite poder ser usado de novo.
     */
    public function forceDelete(Evento $evento): void;
}
