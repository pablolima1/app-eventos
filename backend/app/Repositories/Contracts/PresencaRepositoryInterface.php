<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Eloquent\PresencaRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

#[Bind(PresencaRepository::class)]
interface PresencaRepositoryInterface
{
    public function findForUser(Evento $evento, User $user): ?Presenca;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(Evento $evento, User $user, array $attributes): Presenca;

    public function delete(Presenca $presenca): void;

    /**
     * Apaga todas as presenças do usuário e devolve os eventos afetados (para recalcular totais e termômetro).
     *
     * @return Collection<int, Evento>
     */
    public function deleteAllForUser(User $user): Collection;

    /**
     * Recalcula total_vou e total_talvez do evento a partir das presenças.
     */
    public function refreshTotals(Evento $evento): void;

    /**
     * Presenças abertas que o visitante pode ver (regra em docs/MODELAGEM.md, "Quem pode ver uma presença aberta"):
     * sem bloqueio entre os dois, conta ativa, e visibilidade `todos`, `quem_sigo` (a pessoa segue o visitante)
     * ou `mutuos` (os dois se seguem). Nunca as anônimas, nem a do próprio visitante. Quem o visitante
     * segue aparece primeiro; `visitante_segue` vem calculado.
     *
     * @return LengthAwarePaginator<int, Presenca>
     */
    public function paginateVisibleTo(Evento $evento, User $visitante, int $perPage): LengthAwarePaginator;

    /**
     * Amigos do visitante que vão a cada evento (presença "vou" visível para ele, de quem ele segue),
     * por id do evento, dos que confirmaram por último para os primeiros.
     *
     * @param  list<int>  $eventoIds
     * @return array<int, list<User>>
     */
    public function friendsGoingByEvent(array $eventoIds, User $visitante): array;

    /**
     * Eventos ainda não encerrados em que o usuário confirmou presença (inclusive os cancelados, para o aviso).
     *
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginateUpcomingForUser(User $user, int $perPage): LengthAwarePaginator;

    /**
     * Conta o visitante uma vez por dia. Retorna se a visualização é nova.
     */
    public function registerView(Evento $evento, string $visitanteHash): bool;
}
