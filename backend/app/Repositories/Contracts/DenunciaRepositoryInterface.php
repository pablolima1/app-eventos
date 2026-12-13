<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\DenunciaFiltrosData;
use App\Enums\StatusDenuncia;
use App\Models\AcaoModeracao;
use App\Models\Denuncia;
use App\Models\User;
use App\Repositories\Eloquent\DenunciaRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

#[Bind(DenunciaRepository::class)]
interface DenunciaRepositoryInterface
{
    /**
     * Denúncia ainda não resolvida desta pessoa sobre o mesmo alvo (evita duplicar a fila).
     */
    public function findPendingBy(User $denunciante, Model $alvo): ?Denuncia;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createFor(User $denunciante, Model $alvo, array $attributes): Denuncia;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Denuncia $denuncia, array $attributes): Denuncia;

    /**
     * Fila do painel: mais antigas primeiro nas pendentes (para ninguém esperar demais), mais novas nas demais.
     * Carrega denunciante e alvo, e calcula `pendentes_do_alvo`.
     *
     * @return LengthAwarePaginator<int, Denuncia>
     */
    public function paginate(DenunciaFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * Carrega denunciante e alvo (evento com local; conta excluída vem nula).
     */
    public function loadForReview(Denuncia $denuncia): Denuncia;

    /**
     * Outras denúncias sobre o mesmo alvo, mais novas primeiro.
     *
     * @return Collection<int, Denuncia>
     */
    public function otherForSameTarget(Denuncia $denuncia): Collection;

    /**
     * Ações de moderação sobre o alvo: as ligadas a denúncias dele e, se for uma pessoa, as feitas na conta dela.
     *
     * @return Collection<int, AcaoModeracao>
     */
    public function historyForTarget(Denuncia $denuncia): Collection;

    /**
     * Encerra esta denúncia e as demais pendentes sobre o mesmo alvo.
     */
    public function closePendingForTarget(Denuncia $denuncia, StatusDenuncia $status, User $moderador): void;

    public function close(Denuncia $denuncia, StatusDenuncia $status, User $moderador): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createAction(array $attributes): AcaoModeracao;
}
