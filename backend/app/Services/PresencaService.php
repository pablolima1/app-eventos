<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\PerfilData;
use App\Data\PresencaFormData;
use App\Enums\StatusEvento;
use App\Jobs\RecalcularTermometro;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Confirmação de presença ("vou" / "talvez"), lista de quem vai e visualizações do evento.
 */
final class PresencaService
{
    public const int POR_PAGINA = 30;

    public function __construct(
        private readonly PresencaRepositoryInterface $presencaRepository,
        private readonly DocumentoLegalService $documentoLegalService,
    ) {}

    /**
     * Gênero e idade são copiados do perfil no momento da confirmação: o perfil do público
     * não muda se a pessoa editar o perfil depois.
     *
     * @throws ValidationException quando o perfil está incompleto, faltam aceitar os termos ou o evento não aceita mais presenças
     */
    public function confirmar(User $user, Evento $evento, PresencaFormData $dados): Presenca
    {
        if (! PerfilData::completo($user) || $user->data_nascimento === null || $user->genero === null) {
            throw ValidationException::withMessages([
                'perfil' => 'Complete seu perfil (nome, data de nascimento e gênero) para confirmar presença.',
            ]);
        }

        if ($this->documentoLegalService->temPendentes($user)) {
            throw ValidationException::withMessages([
                'termos' => 'Aceite os termos de uso e a política de privacidade para confirmar presença.',
            ]);
        }

        if ($evento->status !== StatusEvento::Publicado) {
            throw ValidationException::withMessages(['evento' => 'Este evento foi cancelado.']);
        }

        if ($this->terminaEm($evento)->isPast()) {
            throw ValidationException::withMessages(['evento' => 'Este evento já terminou.']);
        }

        $genero = $user->genero;
        $idade = (int) $user->data_nascimento->diffInYears(now());

        return DB::transaction(function () use ($user, $evento, $dados, $genero, $idade): Presenca {
            $presenca = $this->presencaRepository->save($evento, $user, [
                'status' => $dados->status,
                'visibilidade' => $dados->visibilidade ?? $user->visibilidade_padrao,
                'genero' => $genero,
                'idade' => $idade,
            ]);

            $this->presencaRepository->refreshTotals($evento);
            RecalcularTermometro::dispatch($evento->id)->afterCommit();

            return $presenca;
        });
    }

    public function cancelar(User $user, Evento $evento): void
    {
        $presenca = $this->presencaRepository->findForUser($evento, $user);

        if ($presenca === null) {
            return;
        }

        DB::transaction(function () use ($presenca, $evento): void {
            $this->presencaRepository->delete($presenca);
            $this->presencaRepository->refreshTotals($evento);
            RecalcularTermometro::dispatch($evento->id)->afterCommit();
        });
    }

    public function minhaPresenca(Evento $evento, ?User $user): ?Presenca
    {
        return $user === null ? null : $this->presencaRepository->findForUser($evento, $user);
    }

    /**
     * @return LengthAwarePaginator<int, Presenca>
     */
    public function quemVai(Evento $evento, User $visitante): LengthAwarePaginator
    {
        return $this->presencaRepository->paginateVisibleTo($evento, $visitante, self::POR_PAGINA);
    }

    /**
     * @return LengthAwarePaginator<int, Evento>
     */
    public function minhaAgenda(User $user): LengthAwarePaginator
    {
        return $this->presencaRepository->paginateUpcomingForUser($user, self::POR_PAGINA);
    }

    /**
     * Logado: conta pelo usuário. Sem login: pelo identificador que o app gera e guarda no aparelho.
     * Só o hash é gravado (nunca o IP).
     */
    public function registrarVisualizacao(Evento $evento, ?User $user, ?string $dispositivo): void
    {
        $visitante = $user !== null ? "user:{$user->id}" : "dispositivo:{$dispositivo}";

        $this->presencaRepository->registerView(
            $evento,
            hash_hmac('sha256', $visitante, config()->string('app.key')),
        );
    }

    private function terminaEm(Evento $evento): CarbonImmutable
    {
        return $evento->termina_em ?? $evento->inicia_em->addHours(config()->integer('eventos.duracao_padrao_horas'));
    }
}
