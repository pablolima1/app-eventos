<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\EventoFiltrosData;
use App\Models\Evento;
use App\Repositories\Eloquent\EventoRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Acesso a dados de eventos. Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(EventoRepository::class)]
interface EventoRepositoryInterface
{
    /**
     * Eventos com busca, filtros e paginação, com local e cidade carregados.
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
}
