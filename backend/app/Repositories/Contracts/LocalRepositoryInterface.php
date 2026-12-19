<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\LocalExcecaoData;
use App\Data\LocalFiltrosData;
use App\Data\LocalHorarioData;
use App\Models\Local;
use App\Models\LocalExcecao;
use App\Repositories\Eloquent\LocalRepository;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Acesso a dados de locais. Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(LocalRepository::class)]
interface LocalRepositoryInterface
{
    /**
     * Locais com busca, filtro por cidade, ordenação e paginação (com a cidade e o total de eventos).
     *
     * @return LengthAwarePaginator<int, Local>
     */
    public function paginate(LocalFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * Todos os locais, com a cidade, ordenados por cidade e nome (para selects).
     *
     * @return Collection<int, Local>
     */
    public function allWithCidade(): Collection;

    public function findOrFail(int $id): Local;

    /**
     * Inclui os locais excluídos (soft delete).
     */
    public function findWithTrashed(int $id): ?Local;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Local;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Local $local, array $attributes): Local;

    public function delete(Local $local): void;

    /**
     * Troca as exceções do local a partir de `desde` (as anteriores ficam como histórico).
     *
     * @param  list<LocalExcecaoData>  $excecoes
     */
    public function replaceExcecoes(Local $local, array $excecoes, CarbonImmutable $desde): void;

    /**
     * Exceções do local da data de `desde` em diante, por data.
     *
     * @return Collection<int, LocalExcecao>
     */
    public function excecoesDesde(Local $local, CarbonImmutable $desde): Collection;

    /**
     * Troca todo o horário semanal do local pelos intervalos informados.
     *
     * @param  list<LocalHorarioData>  $horarios
     */
    public function replaceHorarios(Local $local, array $horarios): void;

    public function slugExists(int $cidadeId, string $slug, ?int $ignorarId = null): bool;

    public function hasUpcomingEvents(Local $local): bool;

    /**
     * Local da cidade com este nome (sem diferenciar maiúsculas), para ligar uma sugestão a um local já cadastrado.
     */
    public function findByNameInCity(int $cidadeId, string $nome): ?Local;

    /**
     * Locais com horário semanal, com horário especial por vir ou com noites de funcionamento ainda
     * por terminar (para apagar as de quem tirou o horário), com `horarios` carregado.
     *
     * @return Collection<int, Local>
     */
    public function allParaFuncionamento(CarbonImmutable $desde): Collection;
}
