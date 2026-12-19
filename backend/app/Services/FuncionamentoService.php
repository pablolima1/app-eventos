<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Jobs\RecalcularTermometro;
use App\Models\Evento;
use App\Models\Local;
use App\Repositories\Contracts\EventoRepositoryInterface;
use App\Repositories\Contracts\LocalRepositoryInterface;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use App\Support\Funcionamento;
use App\Support\Slug;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Noites de funcionamento: cada intervalo do horário semanal de um local vira um evento do tipo
 * funcionamento nos próximos dias, para as pessoas confirmarem presença, verem quem vai e o
 * público como num evento. Um evento especial publicado no mesmo horário substitui a noite (e
 * herda as presenças dela).
 */
final class FuncionamentoService
{
    /** Quantos dias à frente as noites existem (o agendador renova todo dia). */
    public const int DIAS_A_FRENTE = 14;

    public function __construct(
        private readonly EventoRepositoryInterface $eventoRepository,
        private readonly LocalRepositoryInterface $localRepository,
        private readonly PresencaRepositoryInterface $presencaRepository,
    ) {}

    /**
     * Deixa as noites do local iguais ao horário dele (semana + exceções), de agora até
     * DIAS_A_FRENTE dias: cria as que faltam, acerta as que mudaram e tira as que sobraram. Uma
     * noite cujo horário mudou (ex.: horário especial num feriado) é a que sobrou no mesmo dia da
     * agenda: ela é ajustada e mantém as presenças. Uma noite que sobrou e já tem presença: se um evento
     * especial ocupou o horário, as presenças vão para ele; senão, a noite fica cancelada para quem
     * confirmou ver o aviso.
     */
    public function sincronizar(Local $local): void
    {
        $agora = CarbonImmutable::now();
        $ate = $agora->startOfDay()->addDays(self::DIAS_A_FRENTE + 1);
        $horarios = $local->deleted_at === null ? $local->horarios()->get() : [];
        $excecoes = $this->localRepository->excecoesDesde($local, $agora->subDay());
        $especiais = $this->eventoRepository->especiaisPublicadosEntre($local, $agora, $ate);
        $esperados = array_values(array_filter(
            Funcionamento::intervalosEntre($horarios, $agora, $ate, $excecoes),
            fn (array $intervalo): bool => $this->especialNoIntervalo($especiais, $intervalo[0], $intervalo[1]) === null,
        ));

        DB::transaction(function () use ($local, $agora, $esperados, $especiais): void {
            $existentes = [];

            foreach ($this->eventoRepository->funcionamentosDesde($local, $agora) as $noite) {
                $existentes[$noite->inicia_em->getTimestamp()] = $noite;
            }

            $semNoite = [];

            foreach ($esperados as [$abre, $fecha]) {
                $noite = $existentes[$abre->getTimestamp()] ?? null;

                if ($noite === null) {
                    $semNoite[] = [$abre, $fecha];

                    continue;
                }

                unset($existentes[$abre->getTimestamp()]);
                $this->acertarNoite($local, $noite, $abre, $fecha);
            }

            // Horário que mudou: aproveita a noite que sobrou no mesmo dia, com as presenças dela.
            foreach ($semNoite as [$abre, $fecha]) {
                $chave = $this->noiteDoMesmoDia($existentes, $abre);

                if ($chave === null) {
                    $this->criarNoite($local, $abre, $fecha);

                    continue;
                }

                $noite = $existentes[$chave];
                unset($existentes[$chave]);
                $this->acertarNoite($local, $noite, $abre, $fecha);
            }

            foreach ($existentes as $noite) {
                $this->retirarNoite($noite, $this->especialNoIntervalo($especiais, $noite->inicia_em, $noite->termina_em ?? $noite->inicia_em));
            }
        });
    }

    /**
     * Renova as noites de todos os locais com horário (e limpa as de quem tirou o horário).
     *
     * @return int quantos locais foram sincronizados
     */
    public function sincronizarTodos(): int
    {
        $locais = $this->localRepository->allParaFuncionamento(CarbonImmutable::now());

        foreach ($locais as $local) {
            $this->sincronizar($local);
        }

        return $locais->count();
    }

    private function acertarNoite(Local $local, Evento $noite, CarbonImmutable $abre, CarbonImmutable $fecha): void
    {
        $this->eventoRepository->update($noite, [
            'titulo' => $local->nome,
            'cidade_id' => $local->cidade_id,
            'inicia_em' => $abre,
            'termina_em' => $fecha,
            'status' => StatusEvento::Publicado,
        ]);
    }

    /**
     * A primeira noite que começa no mesmo dia da agenda (antes da virada ainda é o dia anterior).
     *
     * @param  array<int, Evento>  $noites  por início
     */
    private function noiteDoMesmoDia(array $noites, CarbonImmutable $abre): ?int
    {
        $horaVirada = config()->integer('eventos.hora_virada_do_dia');
        $dia = $abre->subHours($horaVirada)->toDateString();

        foreach ($noites as $chave => $noite) {
            if ($noite->inicia_em->subHours($horaVirada)->toDateString() === $dia) {
                return $chave;
            }
        }

        return null;
    }

    private function criarNoite(Local $local, CarbonImmutable $abre, CarbonImmutable $fecha): Evento
    {
        return $this->eventoRepository->create([
            'tipo' => TipoEvento::Funcionamento,
            'cidade_id' => $local->cidade_id,
            'local_id' => $local->id,
            'titulo' => $local->nome,
            'slug' => Slug::unico(
                "{$local->nome} {$abre->format('d-m')}",
                fn (string $slug): bool => $this->eventoRepository->slugExists($slug),
            ),
            'inicia_em' => $abre,
            'termina_em' => $fecha,
            'preco_tipo' => PrecoTipo::NaoInformado,
            'status' => StatusEvento::Publicado,
            'publicado_em' => CarbonImmutable::now(),
        ]);
    }

    private function retirarNoite(Evento $noite, ?Evento $especial): void
    {
        $presencas = $noite->getAttributes()['presencas_count'] ?? 0;
        $temPresencas = is_numeric($presencas) && (int) $presencas > 0;

        if (! $temPresencas) {
            $this->eventoRepository->forceDelete($noite);

            return;
        }

        if ($especial !== null) {
            $this->eventoRepository->moverPresencas($noite, $especial);
            $this->presencaRepository->refreshTotals($especial);
            RecalcularTermometro::dispatch($especial->id)->afterCommit();
            $this->eventoRepository->forceDelete($noite);

            return;
        }

        $this->eventoRepository->update($noite, ['status' => StatusEvento::Cancelado]);
    }

    /**
     * @param  iterable<Evento>  $especiais
     */
    private function especialNoIntervalo(iterable $especiais, CarbonImmutable $abre, CarbonImmutable $fecha): ?Evento
    {
        $duracaoPadrao = config()->integer('eventos.duracao_padrao_horas');

        foreach ($especiais as $especial) {
            $termina = $especial->termina_em ?? $especial->inicia_em->addHours($duracaoPadrao);

            if ($especial->inicia_em < $fecha && $termina > $abre) {
                return $especial;
            }
        }

        return null;
    }
}
